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

namespace OpenSolid\Tests\OpenApiBundle\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaginationTest extends AbstractWebTestCase
{
    use PaginationTestTrait;

    public function testResponsesAreNotStreamed(): void
    {
        $client = self::createClient();
        $client->request('GET', '/products');

        $this->assertNotInstanceOf(StreamedResponse::class, $client->getResponse());
        self::assertResponseNotHasHeader('Vary');
    }

    protected function content(KernelBrowser $client): string
    {
        return $client->getResponse()->getContent();
    }
}
