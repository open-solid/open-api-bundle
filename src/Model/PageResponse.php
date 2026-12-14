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

use Symfony\Component\JsonStreamer\Attribute\JsonStreamable;

/**
 * The body of a paginated response.
 *
 * @template T
 */
#[JsonStreamable]
class PageResponse
{
    /**
     * @param iterable<int, T> $items
     */
    public function __construct(
        public iterable $items,
        public int $totalItems,
    ) {
    }
}
