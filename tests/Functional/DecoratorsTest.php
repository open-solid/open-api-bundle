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

use OpenSolid\CallableInvoker\Decorator\CallableDecoratorInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\JsonStreamer\StreamWriterInterface;

/**
 * Runs the pagination app through the controller decorators.
 */
class DecoratorsTest extends AbstractWebTestCase
{
    use PaginationTestTrait;

    public static function setUpBeforeClass(): void
    {
        if (!interface_exists(CallableDecoratorInterface::class) || !interface_exists(StreamWriterInterface::class)) {
            self::markTestSkipped('The controller decorators require open-solid/callable-invoker (PHP 8.4 or higher) and symfony/json-streamer.');
        }

        parent::setUpBeforeClass();
    }

    public function testResponsesAreStreamed(): void
    {
        $client = self::createClient();
        $client->request('GET', '/products');

        $this->assertInstanceOf(StreamedResponse::class, $client->getResponse());
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $this->assertSame(['Accept', 'Authorization'], $client->getResponse()->getVary());
    }

    public function testVaryHeaderOnResponseAndVoidResults(): void
    {
        $client = self::createClient();

        foreach ([['GET', '/products/raw'], ['DELETE', '/products/Chair'], ['DELETE', '/products']] as [$method, $path]) {
            $client->request($method, $path);

            $this->assertSame(['Accept', 'Authorization'], $client->getResponse()->getVary(), $path);
        }
    }

    public function testOtherFormatsAreLeftToTheResultSubscriber(): void
    {
        $client = self::createClient();
        $client->request('GET', '/products', server: ['HTTP_ACCEPT' => 'application/xml']);

        self::assertResponseIsSuccessful();
        $this->assertNotInstanceOf(StreamedResponse::class, $client->getResponse());
        self::assertResponseNotHasHeader('Vary');
        $this->assertStringContainsString('<totalItems>5</totalItems>', $client->getResponse()->getContent());
    }

    public function testOpenApiDocumentIsNotDecorated(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi.json');

        self::assertResponseIsSuccessful();
        self::assertResponseNotHasHeader('Vary');
    }

    protected function content(KernelBrowser $client): string
    {
        return $client->getInternalResponse()->getContent();
    }
}
