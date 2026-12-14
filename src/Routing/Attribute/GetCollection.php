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

namespace OpenSolid\OpenApiBundle\Routing\Attribute;

/**
 * A GET operation that returns a collection.
 *
 * A PaginatorInterface result is sent as a page: the items and the total number of items.
 * Use "pagination: false" to send the items only.
 */
#[\Attribute(\Attribute::IS_REPEATABLE | \Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
class GetCollection extends \OpenApi\Attributes\Get implements ApiRouteInterface
{
    use ApiRouteTrait;

    public function getMethod(): string
    {
        return 'GET';
    }
}
