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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model;

use OpenSolid\OpenApiBundle\Model\PaginatorInterface;

/**
 * @template T
 *
 * @implements PaginatorInterface<T>
 * @implements \IteratorAggregate<int, T>
 */
class ArrayPaginator implements PaginatorInterface, \IteratorAggregate
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        private readonly array $items,
        private readonly int $page,
        private readonly int $itemsPerPage,
    ) {
    }

    public function getIterator(): \Traversable
    {
        // the keys are the positions in the whole collection, so they do not start at zero after the first page
        return new \ArrayIterator(\array_slice($this->items, ($this->page - 1) * $this->itemsPerPage, $this->itemsPerPage, true));
    }

    public function getTotalItems(): int
    {
        return \count($this->items);
    }
}
