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

namespace OpenSolid\OpenApiBundle\OpenApi\Resolver;

use OpenApi\Attributes\PathParameter;

/**
 * Describes a path parameter whose PHP type is a class, such as a value object.
 *
 * Services implementing this interface are tagged "openapi.path_parameter_schema_resolver"
 * automatically. Use the tag "priority" attribute to order them.
 */
interface PathParameterSchemaResolverInterface
{
    /**
     * Sets the schema and the metadata of the path parameter from its PHP type.
     *
     * The parameter always has a schema when this method is called. A parameter that declares
     * the type or the reference of its schema does not come here.
     *
     * @return bool true to stop the chain, false to let the next resolver try
     */
    public function resolve(\ReflectionParameter $reflector, PathParameter $parameter): bool;
}
