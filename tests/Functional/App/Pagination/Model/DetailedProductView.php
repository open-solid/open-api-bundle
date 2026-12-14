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

use OpenApi\Attributes as OA;
use Symfony\Component\JsonStreamer\Attribute\JsonStreamable;

#[OA\Schema]
#[JsonStreamable]
class DetailedProductView extends ProductView implements NamedInterface
{
    public function __construct(
        string $name,
        #[OA\Property]
        public int $stock,
    ) {
        parent::__construct($name);
    }
}
