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

namespace OpenSolid\Tests\OpenApiBundle\Unit\OpenApi;

use OpenApi\Annotations as OA;
use OpenApi\Attributes as OAT;
use OpenApi\Context;
use OpenApi\Undefined;
use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use OpenSolid\OpenApiBundle\OpenApi\Analyser\Guesser\Operation\OperationQueryParameterGuesser;
use OpenSolid\OpenApiBundle\OpenApi\Analyser\Guesser\Operation\OperationRequestBodyGuesser;
use OpenSolid\OpenApiBundle\OpenApi\Analyser\Guesser\Operation\OperationResponseGuesser;
use OpenSolid\OpenApiBundle\Routing\Attribute\GetCollection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\RateLimit;

class GuessersTest extends TestCase
{
    public function testGuessersIgnoreOtherReflectorsAndAnnotations(): void
    {
        $schema = new OAT\Schema();

        foreach ([new OperationQueryParameterGuesser(), new OperationRequestBodyGuesser(), new OperationResponseGuesser()] as $guesser) {
            $guesser->guess(new \ReflectionClass(GuesserFixture::class), new OAT\Get(), new Context());
            $guesser->guess(new \ReflectionMethod(GuesserFixture::class, 'scalarQuery'), $schema, new Context());
        }

        $this->assertTrue(Undefined::isDefault($schema->properties));
    }

    public function testQueryStringOfScalarTypeIsIgnored(): void
    {
        $operation = new OAT\Get();
        (new OperationQueryParameterGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'scalarQuery'), $operation, new Context());

        $this->assertTrue(Undefined::isDefault($operation->parameters));
    }

    public function testDuplicatedQueryParametersAreIgnored(): void
    {
        $operation = new OAT\Get();
        (new OperationQueryParameterGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'duplicatedQuery'), $operation, new Context());

        $this->assertSame(['name', 'untyped'], array_map(static fn (OA\Parameter $p) => $p->name, $operation->parameters));
    }

    public function testDeclaredRequestBodyIsKept(): void
    {
        $requestBody = new OAT\RequestBody(description: 'Declared');
        $operation = new OAT\Post(requestBody: $requestBody);
        (new OperationRequestBodyGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'unionPayload'), $operation, new Context());

        $this->assertSame($requestBody, $operation->requestBody);
    }

    public function testRequestBodyIsOnlyGuessedForWriteOperations(): void
    {
        $operation = new OAT\Get();
        (new OperationRequestBodyGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'unionPayload'), $operation, new Context());

        $this->assertTrue(Undefined::isDefault($operation->requestBody));
    }

    public function testUnionTypedPayloadIsIgnored(): void
    {
        $operation = new OAT\Post();
        (new OperationRequestBodyGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'unionPayload'), $operation, new Context());

        $this->assertTrue(Undefined::isDefault($operation->requestBody));
    }

    public function testDeclaredResponseWithBodyIsKept(): void
    {
        $operation = new OAT\Get(responses: [
            $ok = new OAT\Response(response: 200, ref: '#/components/responses/Ok'),
            $text = new OAT\Response(response: 'default', description: 'Text', content: new OAT\MediaType(mediaType: 'text/plain')),
        ]);
        (new OperationResponseGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'object'), $operation, new Context());

        $this->assertSame([$ok, $text], $operation->responses);
        $this->assertSame([], $ok->_unmerged);
    }

    public function testInferredBodyIsMergedIntoDeclaredSuccessResponse(): void
    {
        $operation = new OAT\Get(responses: [
            $accepted = new OAT\Response(response: 202, description: 'Accepted'),
        ]);
        (new OperationResponseGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'object'), $operation, new Context());

        $this->assertSame([$accepted], $operation->responses);
        $this->assertCount(1, $accepted->_unmerged);
        $this->assertInstanceOf(OA\JsonContent::class, $accepted->_unmerged[0]);
    }

    public function testDefaultSuccessResponseIsAddedWhenNoneIsDeclared(): void
    {
        $operation = new OAT\Get(responses: [
            $notFound = new OAT\Response(response: 404, description: 'Not found'),
        ]);
        (new OperationResponseGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, 'object'), $operation, new Context());

        $this->assertSame(['200', '404'], array_map(static fn (OA\Response $r) => (string) $r->response, $operation->responses));
        $this->assertSame($notFound, $operation->responses[1]);
    }

    public function testResultsWithoutDocblock(): void
    {
        $guess = static function (OA\Operation $operation, string $method): array {
            (new OperationResponseGuesser())->guess(new \ReflectionMethod(GuesserFixture::class, $method), $operation, new Context());

            return $operation->responses;
        };

        // the type of the resource is not known, so the two responses have no body
        $responses = $guess(new OAT\Put(), 'getOrCreate');
        $this->assertSame(['200', '201'], \array_slice(array_map(static fn (OA\Response $r) => (string) $r->response, $responses), 0, 2));
        $this->assertSame([], $responses[0]->_unmerged);
        $this->assertSame([], $responses[1]->_unmerged);

        // the type of the items is not known
        $page = $guess(new GetCollection('/foo'), 'paginator')[0]->_unmerged[0];
        $this->assertSame('object', $page->type);
        $this->assertSame('array', $page->properties[0]->type);
        $this->assertTrue(Undefined::isDefault($page->properties[0]->items));

        $list = $guess(new OAT\Get(), 'paginator')[0]->_unmerged[0];
        $this->assertSame('array', $list->type);
        $this->assertTrue(Undefined::isDefault($list->items));

        // the body of a ResponseOptions result is not known
        $this->assertSame([], $guess(new OAT\Get(), 'options')[0]->_unmerged);
    }

    public function testRateLimitedOperationDocumentsTheRefusal(): void
    {
        if (!class_exists(RateLimit::class)) {
            $this->markTestSkipped('The #[RateLimit] attribute requires symfony/http-kernel 8.1 or higher.');
        }

        $codes = static function (OA\Operation $operation, string $class, string $method): array {
            (new OperationResponseGuesser())->guess(new \ReflectionMethod($class, $method), $operation, new Context());

            return array_map(static fn (OA\Response $r) => (string) $r->response, $operation->responses);
        };

        // on the method, for each HTTP method
        $this->assertSame(['204', '400', '404', '429'], $codes(new OAT\Get(), GuesserFixture::class, 'limited'));
        // on the method, for another HTTP method
        $this->assertSame(['204', '400', '404'], $codes(new OAT\Get(), GuesserFixture::class, 'limitedOnPost'));
        $this->assertSame(['204', '400', '422', '429'], $codes(new OAT\Post(), GuesserFixture::class, 'limitedOnPost'));
        // on the class
        $this->assertSame(['204', '400', '404', '429'], $codes(new OAT\Delete(), GuesserLimitedFixture::class, '__invoke'));
        // not limited
        $this->assertSame(['200', '400', '404'], $codes(new OAT\Get(), GuesserFixture::class, 'object'));

        // a declared refusal is kept
        $operation = new OAT\Get(responses: [$refusal = new OAT\Response(response: 429, description: 'Slow down')]);
        $this->assertSame(['204', '429'], $codes($operation, GuesserFixture::class, 'limited'));
        $this->assertSame($refusal, $operation->responses[1]);
        $this->assertTrue(Undefined::isDefault($refusal->ref));
    }
}

class GuesserFixture
{
    #[RateLimit('api')]
    public function limited(): void
    {
    }

    #[RateLimit('api', methods: ['POST'])]
    public function limitedOnPost(): void
    {
    }

    public function scalarQuery(#[MapQueryString] string $query): void
    {
    }

    public function duplicatedQuery(#[MapQueryParameter] ?string $name = null, #[MapQueryString] ?GuesserQuery $query = null, #[MapQueryParameter(name: 'name')] ?string $other = null): void
    {
    }

    public function unionPayload(#[MapRequestPayload] GuesserQuery|\stdClass $payload): void
    {
    }

    public function object(): \stdClass
    {
        return new \stdClass();
    }

    public function getOrCreate(): GetOrCreateResource
    {
        return GetOrCreateResource::created(new \stdClass());
    }

    public function paginator(): PaginatorInterface
    {
        throw new \LogicException('Not called.');
    }

    public function options(): ResponseOptions
    {
        return new ResponseOptions();
    }
}

#[RateLimit('api')]
class GuesserLimitedFixture
{
    public function __invoke(): void
    {
    }
}

class GuesserQuery
{
    #[OAT\QueryParameter]
    public ?string $name = null;

    #[OAT\QueryParameter]
    public $untyped;

    public $ignored;
}
