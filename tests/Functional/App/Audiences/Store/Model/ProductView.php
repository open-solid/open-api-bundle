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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\Audiences\Store\Model;

use OpenApi\Attributes as OA;

#[OA\Schema]
class ProductView
{
    public function __construct(
        #[OA\Property]
        public string $name,
    ) {
    }
}
