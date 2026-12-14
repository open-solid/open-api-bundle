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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\PathParameterResolver\Resolver;

use OpenApi\Attributes\PathParameter;
use OpenSolid\OpenApiBundle\OpenApi\Resolver\PathParameterSchemaResolverInterface;
use OpenSolid\Tests\OpenApiBundle\Functional\App\PathParameterResolver\Model\ProductId;

final class ProductIdSchemaResolver implements PathParameterSchemaResolverInterface
{
    public function resolve(\ReflectionParameter $reflector, PathParameter $parameter): bool
    {
        $type = $reflector->getType();

        if (!$type instanceof \ReflectionNamedType || ProductId::class !== $type->getName()) {
            return false;
        }

        $parameter->description = 'The product identifier';
        $parameter->schema->type = 'string';
        $parameter->schema->format = 'uuid';
        $parameter->example = '019d0121-5df2-77df-be75-8933613d53ab';

        return true;
    }
}
