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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\Audiences\Store\Controller;

use OpenSolid\OpenApiBundle\Routing\Attribute\Get;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Audiences\Store\Model\ProductView;

class FindProductsAction
{
    /**
     * @return list<ProductView>
     */
    #[Get('/products', tags: ['Store'])]
    public function __invoke(): array
    {
        return [new ProductView('Chair')];
    }
}
