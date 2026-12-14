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

use Symfony\Component\HttpKernel\Attribute\RateLimit;

class RateLimitTest extends AbstractWebTestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!class_exists(RateLimit::class)) {
            self::markTestSkipped('The #[RateLimit] attribute requires symfony/http-kernel 8.1 or higher.');
        }

        parent::setUpBeforeClass();
    }

    public function testDoc(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi.json');

        self::assertResponseIsSuccessful();
        $this->assertSameFileResponseContent($client->getResponse()->getContent(), 'doc.json');

        $doc = json_decode($client->getResponse()->getContent(), true);

        $this->assertSame(['$ref' => '#/components/responses/429'], $doc['paths']['/search']['get']['responses']['429']);
        $this->assertSame(['$ref' => '#/components/responses/429'], $doc['paths']['/search/reindex']['post']['responses']['429']);
        // the class limits the GET requests only
        $this->assertArrayNotHasKey('429', $doc['paths']['/search/index']['post']['responses']);
        // a declared refusal keeps its description and gets the body of the component response
        $this->assertSame('Wait before the next search', $doc['paths']['/search/slow']['get']['responses']['429']['description']);
        $this->assertSame(
            ['$ref' => '#/components/schemas/TooManyRequestsErrorView'],
            $doc['paths']['/search/slow']['get']['responses']['429']['content']['application/json']['schema'],
        );
        $this->assertArrayHasKey('Retry-After', $doc['components']['responses']['429']['headers']);
        $this->assertArrayNotHasKey('headers', $doc['components']);
    }
}
