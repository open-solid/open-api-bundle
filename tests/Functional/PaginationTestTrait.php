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

/**
 * The same expectations for the two response pipelines: the controller result subscriber
 * and the controller decorators.
 */
trait PaginationTestTrait
{
    public function testDoc(): void
    {
        $client = self::createClient();
        $client->request('GET', '/openapi.json');

        self::assertResponseIsSuccessful();
        $this->assertSameFileResponseContent($client->getResponse()->getContent(), 'doc.json');
    }

    public function testPage(): void
    {
        $client = self::createClient();
        $client->request('GET', '/products');

        self::assertResponseIsSuccessful();
        $this->assertSame('{"items":[{"name":"Chair"},{"name":"Desk"},{"name":"Lamp"},{"name":"Shelf"},{"name":"Stool"}],"totalItems":5}', $this->content($client));

        $client->request('GET', '/products?page=2&itemsPerPage=2');

        self::assertResponseIsSuccessful();
        $this->assertSame('{"items":[{"name":"Lamp"},{"name":"Shelf"}],"totalItems":5}', $this->content($client));
    }

    public function testPaginatorWithoutPagination(): void
    {
        $client = self::createClient();

        foreach (['/products/first', '/products/unpaginated'] as $path) {
            $client->request('GET', $path);

            self::assertResponseIsSuccessful();
            $this->assertStringStartsWith('[{"name":', $this->content($client));
        }

        $client->request('GET', '/products/first');

        $this->assertSame('[{"name":"Lamp"},{"name":"Shelf"}]', $this->content($client));
    }

    public function testGetOrCreateResource(): void
    {
        $client = self::createClient();
        $client->request('PUT', '/products/Chair');

        self::assertResponseStatusCodeSame(200);
        $this->assertSame('{"name":"Chair"}', $this->content($client));

        $client->request('PUT', '/products/Table');

        self::assertResponseStatusCodeSame(201);
        $this->assertSame('{"name":"Table"}', $this->content($client));
    }

    public function testResponseOptions(): void
    {
        $client = self::createClient();
        $client->request('POST', '/products/import');

        self::assertResponseStatusCodeSame(202);
        self::assertResponseHeaderSame('X-Import', 'queued');
        self::assertResponseHasCookie('import');
        $this->assertSame('{"name":"Imported"}', $this->content($client));
    }

    public function testResponseOptionsWithoutContent(): void
    {
        $client = self::createClient();
        $client->request('DELETE', '/products');

        self::assertResponseStatusCodeSame(204);
        self::assertResponseHeaderSame('X-Cleared', '5');
        $this->assertSame('', $this->content($client));
    }

    public function testResponseAndVoidResults(): void
    {
        $client = self::createClient();
        $client->request('GET', '/products/raw');

        self::assertResponseIsSuccessful();
        $this->assertSame('{"raw":true}', $this->content($client));

        $client->request('DELETE', '/products/Chair');

        self::assertResponseStatusCodeSame(204);
        $this->assertSame('', $this->content($client));
    }

    public function testPaginationParamsAreValidated(): void
    {
        $client = self::createClient();

        // 404 is the status code of Symfony for a #[MapQueryString] argument that is not valid
        foreach (['page=0', 'page=-3', 'itemsPerPage=0', 'itemsPerPage=101'] as $query) {
            $client->request('GET', '/products?'.$query);

            self::assertResponseStatusCodeSame(404, $query);
        }

        $client->request('GET', '/products?page=1&itemsPerPage=100');

        self::assertResponseIsSuccessful();
    }

    public function testPaginatorWithoutTheTypeOfTheItems(): void
    {
        $client = self::createClient();
        $client->request('GET', '/edge/untyped-list');

        self::assertResponseIsSuccessful();
        $this->assertSame('[{"name":"Chair"},{"name":"Desk"}]', $this->content($client));

        $client->request('GET', '/edge/untyped-page');

        self::assertResponseIsSuccessful();
        $this->assertSame('{"items":[{"name":"Chair"},{"name":"Desk"}],"totalItems":2}', $this->content($client));

        $client->request('GET', '/edge/names');

        self::assertResponseIsSuccessful();
        $this->assertSame('["Chair","Desk"]', $this->content($client));
    }

    public function testResponseOptionsWithPaginator(): void
    {
        $client = self::createClient();
        $client->request('GET', '/edge/wrapped-page');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Wrapped', 'page');
        $this->assertSame('{"items":[{"name":"Chair"},{"name":"Desk"}],"totalItems":2}', $this->content($client));
    }

    public function testResponseOptionsWithGetOrCreateResource(): void
    {
        $client = self::createClient();
        $client->request('PUT', '/edge/wrapped-resource');

        self::assertResponseStatusCodeSame(201);
        self::assertResponseHeaderSame('X-Wrapped', 'resource');
        $this->assertSame('{"name":"Chair"}', $this->content($client));
    }

    public function testResponseOptionsWithGenerator(): void
    {
        $client = self::createClient();
        $client->request('GET', '/edge/generator');

        self::assertResponseIsSuccessful();
        $this->assertSame('[{"name":"Chair"},{"name":"Desk"}]', $this->content($client));
    }

    public function testResultOfAChildClass(): void
    {
        $client = self::createClient();

        foreach (['/edge/interface', '/edge/parent'] as $path) {
            $client->request('GET', $path);

            self::assertResponseIsSuccessful();
            $this->assertEqualsCanonicalizing(['name' => 'Chair', 'stock' => 3], json_decode($this->content($client), true), $path);
        }
    }

    public function testTwoRoutesOnOneController(): void
    {
        $client = self::createClient();
        $client->request('GET', '/edge/paged');

        $this->assertSame('{"items":[{"name":"Chair"},{"name":"Desk"}],"totalItems":2}', $this->content($client));

        $client->request('GET', '/edge/legacy');

        $this->assertSame('[{"name":"Chair"},{"name":"Desk"}]', $this->content($client));

        $client->request('GET', '/openapi.json');
        $paths = json_decode($client->getResponse()->getContent(), true)['paths'];

        $this->assertSame('object', $paths['/edge/paged']['get']['responses']['200']['content']['application/json']['schema']['type']);
        $this->assertSame('array', $paths['/edge/legacy']['get']['responses']['200']['content']['application/json']['schema']['type']);
    }

    abstract protected function content(KernelBrowser $client): string;
}
