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

use OpenApi\Attributes\QueryParameter;
use OpenApi\Attributes\Schema;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The "page" and "itemsPerPage" query parameters, for a #[MapQueryString] class.
 *
 * The limits in the spec and the validator constraints must stay the same.
 */
trait PaginationParams
{
    #[QueryParameter(
        description: 'Page number',
        schema: new Schema(minimum: 1),
    )]
    #[Assert\GreaterThanOrEqual(1)]
    public int $page = 1;

    #[QueryParameter(
        description: 'Number of items per page',
        schema: new Schema(maximum: 100, minimum: 1),
    )]
    #[Assert\Range(min: 1, max: 100)]
    public int $itemsPerPage = 20;
}
