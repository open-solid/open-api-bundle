<?php

declare(strict_types=1);

/*
 * This file is part of OpenSolid package.
 *
 * (c) Yonel Ceruto <open@yceruto.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace OpenSolid\Tests\OpenApiBundle\Unit\HttpKernel;

use OpenSolid\CallableInvoker\CallableMetadata;
use OpenSolid\CallableInvoker\Decorator\CallableClosure;
use OpenSolid\CallableInvoker\Decorator\CallableDecoratorInterface;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiEarlyResponseDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiGetOrCreateResourceDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiPaginationDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiResponseDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiVaryHeaderDecorator;
use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;
use OpenSolid\OpenApiBundle\Model\PageResponse;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use OpenSolid\OpenApiBundle\Routing\Attribute\Get;
use OpenSolid\OpenApiBundle\Routing\Attribute\GetCollection;
use OpenSolid\OpenApiBundle\Routing\Attribute\Post;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsMetadata;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\JsonStreamer\StreamWriterInterface;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolver;

class DecoratorsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!interface_exists(CallableDecoratorInterface::class)) {
            $this->markTestSkipped('The controller decorators require open-solid/callable-invoker (PHP 8.4 or higher).');
        }
    }

    public function testSupports(): void
    {
        $decorator = new ApiVaryHeaderDecorator([]);
        $api = [new Get('/foo')];

        $this->assertTrue($decorator->supports($this->metadata($api)));
        $this->assertTrue($decorator->supports($this->metadata($api, new Request(server: ['HTTP_ACCEPT' => 'application/json']))));
        // not a controller call
        $this->assertFalse($decorator->supports(new CallableMetadata(new \ReflectionFunction(static fn () => null), [], [])));
        // not an API controller
        $this->assertFalse($decorator->supports($this->metadata([new \stdClass()])));
        // another format
        $this->assertFalse($decorator->supports($this->metadata($api, new Request(server: ['HTTP_ACCEPT' => 'application/xml']))));
        // a sub-request
        $this->assertFalse($decorator->supports($this->metadata($api, type: HttpKernelInterface::SUB_REQUEST)));
    }

    public function testEarlyResponse(): void
    {
        $decorator = new ApiEarlyResponseDecorator(TypeResolver::create());

        $response = new Response('raw');
        $this->assertSame($response, $decorator->decorate($this->closure($response), $this->metadata([new Get('/foo')])));

        $this->assertSame(204, $decorator->decorate($this->closure(null), $this->metadata([new Get('/foo')]))->getStatusCode());
        $this->assertSame(202, $decorator->decorate($this->closure(null), $this->metadata([new Get('/foo', statusCode: 202)]))->getStatusCode());

        $metadata = $this->metadata([new Get('/foo')], function: static fn (): \stdClass => new \stdClass());
        $result = new \stdClass();

        $this->assertSame($result, $decorator->decorate($this->closure($result), $metadata));
        $this->assertSame(\stdClass::class, (string) $metadata->getAttribute('return_type'));

        // without a return type
        $metadata = $this->metadata([new Get('/foo')]);

        $this->assertSame($result, $decorator->decorate($this->closure($result), $metadata));
        $this->assertNull($metadata->getAttribute('return_type'));
    }

    public function testResponseWithoutTheReturnType(): void
    {
        if (!interface_exists(StreamWriterInterface::class)) {
            $this->markTestSkipped('The response decorator requires symfony/json-streamer.');
        }

        $writer = new class implements StreamWriterInterface {
            public array $types = [];

            public function write(mixed $data, Type $type, array $options = []): \Traversable&\Stringable
            {
                $this->types[] = (string) $type;

                return new class extends \ArrayIterator implements \Stringable {
                    public function __toString(): string
                    {
                        return '';
                    }
                };
            }
        };
        $decorator = new ApiResponseDecorator($writer);
        $metadata = $this->metadata([new Post('/foo')]);
        $metadata->setAttribute('return_type', null);

        $response = $decorator->decorate($this->closure(new DecoratorResult()), $metadata);

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame([DecoratorResult::class], $writer->types);

        $raw = new Response('raw');
        $this->assertSame($raw, $decorator->decorate($this->closure($raw), $metadata));
    }

    public function testGetOrCreateResourceWithoutTheTypeOfTheResource(): void
    {
        $decorator = new ApiGetOrCreateResourceDecorator();
        $metadata = $this->metadata([new Get('/foo')]);
        $metadata->setAttribute('return_type', Type::object(GetOrCreateResource::class));

        $this->assertSame('foo', $decorator->decorate($this->closure('foo'), $metadata));

        $options = $decorator->decorate($this->closure(GetOrCreateResource::created($resource = new \stdClass())), $metadata);

        $this->assertInstanceOf(ResponseOptions::class, $options);
        $this->assertSame($resource, $options->response);
        $this->assertSame(201, $options->statusCode);
        $this->assertSame(\stdClass::class, (string) $options->type);

        $options = $decorator->decorate($this->closure(GetOrCreateResource::existing($resource)->map(static fn (\stdClass $r): \ArrayObject => new \ArrayObject())), $metadata);

        $this->assertSame(200, $options->statusCode);
        $this->assertSame(\ArrayObject::class, (string) $options->type);

        // the declared type is an interface: the JSON streamer needs the class of the resource
        $metadata->setAttribute('return_type', Type::generic(Type::object(GetOrCreateResource::class), Type::object(\Countable::class)));
        $options = $decorator->decorate($this->closure(GetOrCreateResource::created(new \ArrayObject())), $metadata);

        $this->assertSame(\ArrayObject::class, (string) $options->type);

        $metadata->setAttribute('return_type', Type::generic(Type::object(GetOrCreateResource::class), Type::object(\ArrayObject::class)));
        $options = $decorator->decorate($this->closure(new ResponseOptions(GetOrCreateResource::created(new \ArrayObject()), statusCode: 202, headers: ['X-Foo' => 'bar'])), $metadata);

        $this->assertInstanceOf(\ArrayObject::class, $options->response);
        $this->assertSame(202, $options->statusCode);
        $this->assertSame(['X-Foo' => 'bar'], $options->headers);
        $this->assertSame(\ArrayObject::class, (string) $options->type);
    }

    public function testPaginationWithoutTheTypeOfTheItems(): void
    {
        $decorator = new ApiPaginationDecorator();
        $paginator = new class implements PaginatorInterface, \IteratorAggregate {
            public function getIterator(): \Traversable
            {
                return new \ArrayIterator([5 => 'a', 9 => 'b']);
            }

            public function getTotalItems(): int
            {
                return 7;
            }
        };

        $metadata = $this->metadata([new GetCollection('/foo')]);
        $metadata->setAttribute('return_type', Type::object(PaginatorInterface::class));

        $this->assertSame('foo', $decorator->decorate($this->closure('foo'), $metadata));

        $options = $decorator->decorate($this->closure($paginator), $metadata);

        $this->assertInstanceOf(PageResponse::class, $options->response);
        $this->assertSame(['a', 'b'], iterator_to_array($options->response->items, false));
        $this->assertSame(7, $options->response->totalItems);
        $this->assertSame(PageResponse::class.'<mixed>', (string) $options->type);

        $metadata = $this->metadata([new Get('/foo')]);
        $metadata->setAttribute('return_type', Type::object(PaginatorInterface::class));
        $options = $decorator->decorate($this->closure($paginator), $metadata);

        $this->assertSame(['a', 'b'], iterator_to_array($options->response, false));
        $this->assertSame('iterable<int, mixed>', (string) $options->type);
    }

    public function testVaryHeader(): void
    {
        $metadata = $this->metadata([new Get('/foo')]);

        $response = (new ApiVaryHeaderDecorator([]))->decorate($this->closure(new Response()), $metadata);
        $this->assertFalse($response->hasVary());

        $response = (new ApiVaryHeaderDecorator(['Accept']))->decorate($this->closure(new Response()), $metadata);
        $this->assertSame(['Accept'], $response->getVary());

        $this->assertSame('foo', (new ApiVaryHeaderDecorator(['Accept']))->decorate($this->closure('foo'), $metadata));
    }

    private function closure(mixed $result): CallableClosure
    {
        return new CallableClosure(static fn () => $result, []);
    }

    private function metadata(array $attributes, ?Request $request = null, int $type = HttpKernelInterface::MAIN_REQUEST, ?\Closure $function = null): CallableMetadata
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $request ??= new Request();
        $function ??= static fn () => null;

        // Symfony 8.1+ takes a flat list of attributes, older versions a list for each class
        if (!class_exists(ControllerArgumentsMetadata::class)) {
            $grouped = [];
            foreach ($attributes as $attribute) {
                $grouped[$attribute::class][] = $attribute;
            }
            $attributes = $grouped;
        }

        $controllerEvent = new ControllerEvent($kernel, $function, $request, $type);
        $controllerEvent->setController($function, $attributes);
        $event = new ControllerArgumentsEvent($kernel, $controllerEvent, [], $request, $type);

        return new CallableMetadata(new \ReflectionFunction($function), ['event' => $event, 'request' => $request], ['kernel.controller']);
    }
}

class DecoratorResult
{
}
