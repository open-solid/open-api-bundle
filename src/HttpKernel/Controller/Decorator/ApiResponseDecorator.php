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

namespace OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator;

use OpenSolid\CallableInvoker\CallableMetadata;
use OpenSolid\CallableInvoker\Decorator\CallableClosure;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\ControllerOperation;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\JsonStreamer\StreamWriterInterface;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\CollectionType;
use Symfony\Component\TypeInfo\Type\NullableType;

/**
 * Streams the controller result as JSON.
 */
final readonly class ApiResponseDecorator extends AbstractApiDecorator
{
    public function __construct(
        private StreamWriterInterface $streamWriter,
    ) {
    }

    public function decorate(CallableClosure $callable, CallableMetadata $metadata): mixed
    {
        $result = $callable->call();

        if ($result instanceof Response) {
            return $result;
        }

        $options = $result instanceof ResponseOptions ? $result : new ResponseOptions($result, $this->resultType($result, $metadata->getAttribute('return_type')));
        $attributes = $this->controllerAttributes($metadata);

        if (null === $options->response) {
            $response = new Response(status: $options->statusCode ?? ControllerOperation::guessStatusCode($attributes, 204));
        } else {
            $response = new StreamedResponse(
                $this->streamWriter->write($options->response, $this->streamType($options)),
                $options->statusCode ?? ControllerOperation::guessStatusCode($attributes),
                ['Content-Type' => 'application/json'],
            );
        }

        $response->headers->add($options->headers ?? []);

        foreach ($options->cookies ?? [] as $cookie) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }

    private function streamType(ResponseOptions $options): Type
    {
        $type = $options->type instanceof NullableType ? $options->type->getWrappedType() : $options->type;

        // The type of a Traversable is not read from its items: a generator can be read one
        // time only. Without the type of the items, they are sent as a JSON array.
        if ($options->response instanceof \Traversable && !$type instanceof CollectionType) {
            return Type::iterable(Type::mixed(), Type::int());
        }

        return $options->type ?? Type::fromValue($options->response);
    }
}
