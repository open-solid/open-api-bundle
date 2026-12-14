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
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\TypeInfo\Exception\ExceptionInterface;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolverInterface;

/**
 * Ends the chain for a controller that returns a Response or nothing. For any other result,
 * it resolves the return type of the controller for the next decorators: the "return_type"
 * attribute of the metadata, null when the type is not known.
 */
final readonly class ApiEarlyResponseDecorator extends AbstractApiDecorator
{
    public function __construct(
        private TypeResolverInterface $typeResolver,
    ) {
    }

    public function decorate(CallableClosure $callable, CallableMetadata $metadata): mixed
    {
        $result = $callable->call();

        if ($result instanceof Response) {
            return $result;
        }

        if (null === $result) {
            return new Response(status: ControllerOperation::guessStatusCode($this->controllerAttributes($metadata), 204));
        }

        try {
            $returnType = $this->typeResolver->resolve($metadata->function);
        } catch (ExceptionInterface) {
            // a controller without a return type: the type comes from the result
            $returnType = null;
        }

        $metadata->setAttribute('return_type', $returnType);

        return $result;
    }
}
