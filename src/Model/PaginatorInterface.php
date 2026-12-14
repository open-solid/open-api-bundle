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
 * One page of a collection, with the size of the whole collection.
 *
 * A #[GetCollection] operation sends it as a PageResponse.
 *
 * @template T
 *
 * @extends \Traversable<array-key, T>
 */
interface PaginatorInterface extends \Traversable
{
    /**
     * Gets the number of items in the whole collection.
     */
    public function getTotalItems(): int;
}
