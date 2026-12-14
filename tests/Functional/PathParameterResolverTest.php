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

class PathParameterResolverTest extends AbstractWebTestCase
{
    public function testDoc(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi.json');

        self::assertResponseIsSuccessful();
        $this->assertSameFileResponseContent($client->getResponse()->getContent(), 'doc.json');

        $parameters = json_decode($client->getResponse()->getContent(), true)['paths']['/products/{id}/variants/{sku}/{position}']['get']['parameters'];

        $this->assertSame([
            'name' => 'id',
            'in' => 'path',
            'description' => 'The product identifier',
            'required' => true,
            'schema' => ['type' => 'string', 'format' => 'uuid'],
            'example' => '019d0121-5df2-77df-be75-8933613d53ab',
        ], $parameters[0]);
        $this->assertSame(['type' => 'string', 'pattern' => '^[A-Z]{3}-\\d{4}$'], $parameters[1]['schema']);
        $this->assertSame(['type' => 'integer'], $parameters[2]['schema']);
    }
}
