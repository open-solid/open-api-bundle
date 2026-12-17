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

use OpenSolid\Tests\OpenApiBundle\Functional\App\Audiences\GeneratorConsumer;

class AudiencesTest extends AbstractWebTestCase
{
    public function testDefaultAudience(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi.json');

        self::assertResponseIsSuccessful();
        $this->assertSameFileResponseContent($client->getResponse()->getContent(), 'store.json');
    }

    public function testNamedAudience(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi/partner-v2.json');

        self::assertResponseIsSuccessful();
        $this->assertSameFileResponseContent($client->getResponse()->getContent(), 'partner.json');

        $client->request('GET', '/openapi/store.json');

        self::assertResponseIsSuccessful();
        $this->assertSameFileResponseContent($client->getResponse()->getContent(), 'store.json');
    }

    public function testNamedAudienceAsYaml(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi/partner-v2.yaml');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/x-yaml');
        $this->assertStringContainsString("title: 'Partner API'", $client->getResponse()->getContent());
        $this->assertStringNotContainsString('/products', $client->getResponse()->getContent());
    }

    public function testUnknownAudience(): void
    {
        $client = self::createClient();

        foreach (['/openapi/unknown.json', '/openapi/unknown.yaml', '/openapi/unknown', '/openapi/unknown/schema/OrderView'] as $path) {
            $client->request('GET', $path);

            self::assertResponseStatusCodeSame(404);
        }
    }

    public function testJsonSchema(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi/partner-v2/schema/OrderView');

        self::assertResponseIsSuccessful();
        $this->assertSame('integer', json_decode($client->getResponse()->getContent(), true)['properties']['total']['type']);

        // the default audience does not have the schemas of the other audiences
        $client->request('GET', '/schema/OrderView');

        self::assertResponseStatusCodeSame(404);

        $client->request('GET', '/schema/ProductView');

        self::assertResponseIsSuccessful();
    }

    public function testUserInterface(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');
        $content = $client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        $this->assertStringContainsString("url: 'openapi.json'", $content);
        $this->assertStringContainsString('request.headers.accept = "application\/json";', $content);
        $this->assertStringContainsString('href="openapi/partner-v2"', $content);
        $this->assertMatchesRegularExpression('/font-weight: bold">store</', $content);

        $client->request('GET', '/openapi/partner-v2');
        $content = $client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        $this->assertStringContainsString("url: 'partner-v2.json'", $content);
        $this->assertMatchesRegularExpression('/font-weight: bold">partner-v2</', $content);
    }

    public function testGeneratorServices(): void
    {
        $consumer = self::getContainer()->get(GeneratorConsumer::class);

        $this->assertSame('store', $consumer->generators->getDefaultAudience());
        $this->assertSame(['partner-v2', 'store'], $consumer->generators->getAudiences());
        $this->assertTrue($consumer->generators->has('partner-v2'));
        $this->assertFalse($consumer->generators->has('default'));
        $this->assertSame($consumer->generator, $consumer->storeGenerator);
        $this->assertSame($consumer->generators->get(), $consumer->storeGenerator);
        $this->assertSame($consumer->generators->get('partner-v2'), $consumer->partnerV2Generator);
        $this->assertSame('Partner API', $consumer->partnerV2Generator->generate()->info->title);
    }

    public function testExportOneAudience(): void
    {
        $tester = $this->getApplicationTester();
        $tester->run([
            'command' => 'openapi:export',
            '--audience' => 'partner-v2',
            '--output' => $filename = sys_get_temp_dir().'/oab-audiences-partner.json',
        ]);

        $tester->assertCommandIsSuccessful();
        $this->assertSameFileResponseContent(file_get_contents($filename), 'partner.json');
    }

    public function testExportAllAudiences(): void
    {
        $dir = sys_get_temp_dir().'/oab-audiences-all';
        @mkdir($dir);

        $tester = $this->getApplicationTester();
        $tester->run(['command' => 'openapi:export', '--all' => true, '--output' => $dir.'/openapi.json']);

        $tester->assertCommandIsSuccessful();
        $this->assertSameFileResponseContent(file_get_contents($dir.'/openapi.json'), 'store.json');
        $this->assertSameFileResponseContent(file_get_contents($dir.'/openapi.partner-v2.json'), 'partner.json');

        // without a file extension
        $tester->run(['command' => 'openapi:export', '--all' => true, '--output' => $dir.'/spec']);

        $tester->assertCommandIsSuccessful();
        $this->assertFileExists($dir.'/spec');
        $this->assertFileExists($dir.'/spec.partner-v2');
    }
}
