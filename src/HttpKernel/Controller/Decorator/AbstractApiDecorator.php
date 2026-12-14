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
use OpenSolid\CallableInvoker\Decorator\CallableDecoratorInterface;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\ControllerOperation;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\NullableType;
use Symfony\Component\TypeInfo\Type\ObjectType;

/**
 * A decorator of the controllers that have an OpenAPI operation attribute, for JSON responses.
 *
 * Any other controller, and a request for another format, is left to
 * {@see \OpenSolid\OpenApiBundle\HttpKernel\Controller\ControllerResultSubscriber}.
 */
abstract readonly class AbstractApiDecorator implements CallableDecoratorInterface
{
    public function supports(CallableMetadata $metadata): bool
    {
        $event = $metadata->context['event'] ?? null;

        if (!$event instanceof ControllerArgumentsEvent) {
            return false;
        }

        return $event->isMainRequest()
            && 'json' === $event->getRequest()->getPreferredFormat('json')
            && ControllerOperation::isApi($event->getAttributes());
    }

    /**
     * @return array<class-string, list<object>>
     */
    protected function controllerAttributes(CallableMetadata $metadata): array
    {
        return $metadata->context['event']->getAttributes();
    }

    /**
     * Gives the type of a result from the type that the controller declares.
     *
     * The JSON streamer writes the properties of the type it gets. When the controller declares
     * an interface or a parent class, the type is the class of the result.
     */
    protected function resultType(mixed $result, ?Type $declaredType): ?Type
    {
        $type = $declaredType instanceof NullableType ? $declaredType->getWrappedType() : $declaredType;

        if (\is_object($result) && $type instanceof ObjectType && $result::class !== $type->getClassName()) {
            return Type::object($result::class);
        }

        return $declaredType;
    }

    /**
     * Applies the options of a ResponseOptions result to the response of the value it holds.
     */
    protected function withOptions(?ResponseOptions $options, mixed $response, ?Type $type, ?int $statusCode = null): ResponseOptions
    {
        return new ResponseOptions(
            $response,
            $options?->type ?? $type,
            $options?->statusCode ?? $statusCode,
            $options?->headers,
            $options?->cookies,
        );
    }
}
