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

use OpenSolid\OpenApiBundle\Attribute\Path;
use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use OpenSolid\OpenApiBundle\Routing\Attribute\Delete;
use OpenSolid\OpenApiBundle\Routing\Attribute\Get;
use OpenSolid\OpenApiBundle\Routing\Attribute\GetCollection;
use OpenSolid\OpenApiBundle\Routing\Attribute\Post;
use OpenSolid\OpenApiBundle\Routing\Attribute\Put;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model\ArrayPaginator;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model\FindProductsQuery;
use OpenSolid\Tests\OpenApiBundle\Functional\App\Pagination\Model\ProductView;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;

class ProductsController
{
    private const NAMES = ['Chair', 'Desk', 'Lamp', 'Shelf', 'Stool'];

    /**
     * @return PaginatorInterface<ProductView>
     */
    #[GetCollection('/products')]
    public function find(#[MapQueryString] ?FindProductsQuery $query = null): PaginatorInterface
    {
        $query ??= new FindProductsQuery();

        return new ArrayPaginator(array_map(static fn (string $name) => new ProductView($name), self::NAMES), $query->page, $query->itemsPerPage);
    }

    /**
     * @return PaginatorInterface<ProductView>
     */
    #[Get('/products/first')]
    public function first(): PaginatorInterface
    {
        return new ArrayPaginator(array_map(static fn (string $name) => new ProductView($name), self::NAMES), 2, 2);
    }

    /**
     * @return PaginatorInterface<ProductView>
     */
    #[GetCollection('/products/unpaginated', pagination: false)]
    public function unpaginated(): PaginatorInterface
    {
        return new ArrayPaginator(array_map(static fn (string $name) => new ProductView($name), self::NAMES), 1, 2);
    }

    /**
     * @return GetOrCreateResource<ProductView>
     */
    #[Put('/products/{name}')]
    public function getOrCreate(#[Path] string $name): GetOrCreateResource
    {
        $product = new ProductView($name);

        return \in_array($name, self::NAMES, true) ? GetOrCreateResource::existing($product) : GetOrCreateResource::created($product);
    }

    #[Post('/products/import', statusCode: 202)]
    public function import(): ResponseOptions
    {
        return new ResponseOptions(
            new ProductView('Imported'),
            statusCode: 202,
            headers: ['X-Import' => 'queued'],
            cookies: [Cookie::create('import', '1')],
        );
    }

    #[Delete('/products', statusCode: 204)]
    public function clear(): ResponseOptions
    {
        return new ResponseOptions(headers: ['X-Cleared' => '5']);
    }

    #[Get('/products/raw')]
    public function raw(): JsonResponse
    {
        return new JsonResponse(['raw' => true]);
    }

    #[Delete('/products/{name}')]
    public function delete(#[Path] string $name): void
    {
    }
}
