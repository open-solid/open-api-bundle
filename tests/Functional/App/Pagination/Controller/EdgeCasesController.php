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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Controller;

use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use OpenSolid\OpenApiBundle\Routing\Attribute\Get;
use OpenSolid\OpenApiBundle\Routing\Attribute\GetCollection;
use OpenSolid\OpenApiBundle\Routing\Attribute\Put;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model\ArrayPaginator;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model\DetailedProductView;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model\NamedInterface;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model\ProductView;

class EdgeCasesController
{
    #[Get('/edge/untyped-list')]
    public function untypedList(): PaginatorInterface
    {
        return $this->paginator();
    }

    #[GetCollection('/edge/untyped-page')]
    public function untypedPage(): PaginatorInterface
    {
        return $this->paginator();
    }

    /**
     * @return PaginatorInterface<string>
     */
    #[GetCollection('/edge/names', pagination: false)]
    public function names(): PaginatorInterface
    {
        return new ArrayPaginator(['Chair', 'Desk'], 1, 2);
    }

    #[GetCollection('/edge/wrapped-page')]
    public function wrappedPage(): ResponseOptions
    {
        return new ResponseOptions($this->paginator(), headers: ['X-Wrapped' => 'page']);
    }

    #[Put('/edge/wrapped-resource')]
    public function wrappedResource(): ResponseOptions
    {
        return new ResponseOptions(GetOrCreateResource::created(new ProductView('Chair')), headers: ['X-Wrapped' => 'resource']);
    }

    #[Get('/edge/generator')]
    public function generator(): ResponseOptions
    {
        return new ResponseOptions((static function () {
            yield new ProductView('Chair');
            yield new ProductView('Desk');
        })());
    }

    #[Get('/edge/interface')]
    public function interface(): NamedInterface
    {
        return new DetailedProductView('Chair', 3);
    }

    #[Get('/edge/parent')]
    public function parent(): ProductView
    {
        return new DetailedProductView('Chair', 3);
    }

    /**
     * @return PaginatorInterface<ProductView>
     */
    #[GetCollection('/edge/paged')]
    #[Get('/edge/legacy')]
    public function twoRoutes(): PaginatorInterface
    {
        return $this->paginator();
    }

    private function paginator(): ArrayPaginator
    {
        return new ArrayPaginator([new ProductView('Chair'), new ProductView('Desk')], 1, 2);
    }
}
