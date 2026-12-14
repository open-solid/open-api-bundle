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

namespace OpenSolid\OpenApiBundle\Model;

/**
 * The result of an operation that returns a resource it found, or the resource it created.
 *
 * The response status code is 200 for a resource that was there and 201 for a new one.
 *
 * @template T of object
 */
final readonly class GetOrCreateResource
{
    /**
     * @template TInstance of object
     *
     * @param TInstance $resource
     *
     * @return self<TInstance>
     */
    public static function created(object $resource): self
    {
        return new self($resource, true);
    }

    /**
     * @template TInstance of object
     *
     * @param TInstance $resource
     *
     * @return self<TInstance>
     */
    public static function existing(object $resource): self
    {
        return new self($resource, false);
    }

    /**
     * @param T $resource
     */
    private function __construct(
        public object $resource,
        public bool $created,
    ) {
    }

    /**
     * @template TMapped of object
     *
     * @param \Closure(T): TMapped $mapper
     *
     * @return self<TMapped>
     */
    public function map(\Closure $mapper): self
    {
        return new self($mapper($this->resource), $this->created);
    }
}
