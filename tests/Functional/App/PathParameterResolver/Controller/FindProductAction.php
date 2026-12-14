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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\PathParameterResolver\Controller;

use OpenSolid\OpenApiBundle\Attribute\Path;
use OpenSolid\OpenApiBundle\Routing\Attribute\Get;
use OpenSolid\Tests\OpenApiBundle\Functional\App\PathParameterResolver\Model\ProductId;
use OpenSolid\Tests\OpenApiBundle\Functional\App\PathParameterResolver\Model\Sku;

class FindProductAction
{
    #[Get('/products/{id}/variants/{sku}/{position}')]
    public function __invoke(#[Path] ProductId $id, #[Path] Sku $sku, #[Path] int $position): void
    {
    }
}
