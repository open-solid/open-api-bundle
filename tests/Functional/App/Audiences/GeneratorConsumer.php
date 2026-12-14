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

namespace OpenSolid\Tests\OpenApiBundle\Functional\App\Audiences;

use OpenSolid\OpenApiBundle\Generator;
use OpenSolid\OpenApiBundle\Generators;

class GeneratorConsumer
{
    public function __construct(
        public Generators $generators,
        public Generator $generator,
        public Generator $storeGenerator,
        public Generator $partnerV2Generator,
    ) {
    }
}
