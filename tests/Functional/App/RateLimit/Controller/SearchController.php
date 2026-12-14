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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\RateLimit\Controller;

use OpenApi\Attributes as OA;
use OpenSolid\OpenApiBundle\Routing\Attribute\Get;
use OpenSolid\OpenApiBundle\Routing\Attribute\Post;
use Symfony\Component\HttpKernel\Attribute\RateLimit;

#[RateLimit('search', methods: ['GET'])]
class SearchController
{
    #[Get('/search')]
    public function search(): void
    {
    }

    #[Get('/search/slow', responses: [new OA\Response(response: 429, description: 'Wait before the next search')])]
    public function slow(): void
    {
    }

    #[Post('/search/index')]
    public function index(): void
    {
    }

    #[RateLimit('reindex')]
    #[Post('/search/reindex')]
    public function reindex(): void
    {
    }
}
