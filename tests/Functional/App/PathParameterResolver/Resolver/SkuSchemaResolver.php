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
use OpenSolid\Tests\OpenApiBundle\Functional\App\PathParameterResolver\Model\Sku;

final class SkuSchemaResolver implements PathParameterSchemaResolverInterface
{
    public function resolve(\ReflectionParameter $reflector, PathParameter $parameter): bool
    {
        $type = $reflector->getType();

        if (!$type instanceof \ReflectionNamedType || Sku::class !== $type->getName()) {
            return false;
        }

        $parameter->schema->type = 'string';
        $parameter->schema->pattern = '^[A-Z]{3}-\\d{4}$';

        return true;
    }
}
