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
use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\GenericType;

/**
 * Unwraps a GetOrCreateResource result: 201 for a new resource, 200 for one that was there.
 */
final readonly class ApiGetOrCreateResourceDecorator extends AbstractApiDecorator
{
    public function decorate(CallableClosure $callable, CallableMetadata $metadata): mixed
    {
        $result = $callable->call();
        $options = $result instanceof ResponseOptions ? $result : null;
        $resource = null === $options ? $result : $options->response;

        if (!$resource instanceof GetOrCreateResource) {
            return $result;
        }

        // "@return GetOrCreateResource<ProductView>" gives the type of the resource.
        // Without it, the type is the class of the resource.
        $returnType = $metadata->getAttribute('return_type');
        $type = $returnType instanceof GenericType ? $returnType->getVariableTypes()[0] ?? null : null;

        return $this->withOptions(
            $options,
            $resource->resource,
            $this->resultType($resource->resource, $type) ?? Type::object($resource->resource::class),
            $resource->created ? 201 : 200,
        );
    }
}
