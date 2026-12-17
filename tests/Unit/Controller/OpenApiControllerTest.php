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

namespace OpenSolid\Tests\OpenApiBundle\Unit\Controller;

use OpenApi\Analysers\AttributeAnnotationFactory;
use OpenApi\Analysers\ReflectionAnalyser;
use OpenSolid\OpenApiBundle\Controller\OpenApiController;
use OpenSolid\OpenApiBundle\Generator;
use OpenSolid\OpenApiBundle\Generators;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class OpenApiControllerTest extends TestCase
{
    public static function provideActions(): iterable
    {
        yield ['index'];
        yield ['yaml'];
        yield ['json'];
        yield ['jsonSchema'];
    }

    #[DataProvider('provideActions')]
    public function testSpecNotFound(string $action): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Empty'));

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('OpenAPI spec not found.');

        match ($action) {
            'index' => $controller->index($this->createStub(UrlGeneratorInterface::class)),
            'jsonSchema' => $controller->jsonSchema(new Request(), 'Foo'),
            default => $controller->{$action}(),
        };
    }

    public function testSchemaNotFound(): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Invalid'));

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Schema "Foo" not found.');

        $controller->jsonSchema(new Request(), 'Foo');
    }

    public function testValidationErrorsAreShown(): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Invalid'));
        $content = $controller->index($this->createStub(UrlGeneratorInterface::class))->getContent();

        $this->assertStringContainsString('Required @OA\Info() not found', $content);
    }

    public function testValidationWithoutMessages(): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Invalid', new NullLogger()));
        $content = $controller->index($this->createStub(UrlGeneratorInterface::class))->getContent();

        $this->assertStringContainsString('OpenAPI spec is invalid.', $content);
    }

    public function testDefaultAcceptOfTheSwaggerUiRequests(): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Invalid'));
        $content = $controller->index($this->createStub(UrlGeneratorInterface::class))->getContent();

        $this->assertStringContainsString('requestInterceptor:', $content);
        $this->assertStringContainsString("if (!request.loadSpec && '*/*' === request.headers.accept) {", $content);
        $this->assertStringContainsString('request.headers.accept = "application\/json";', $content);
    }

    public function testAnotherDefaultAcceptIsEncodedForJavaScript(): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Invalid'), null, 'application/xml";</script><b>\'&');
        $content = $controller->index($this->createStub(UrlGeneratorInterface::class))->getContent();

        $this->assertStringContainsString('request.headers.accept = "application\/xml\u0022;\u003C\/script\u003E\u003Cb\u003E\u0027\u0026";', $content);
        $this->assertStringNotContainsString('<b>', $content);
    }

    public function testNoDefaultAccept(): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Invalid'), null, null);
        $content = $controller->index($this->createStub(UrlGeneratorInterface::class))->getContent();

        $this->assertStringContainsString("dom_id: '#swagger-ui',", $content);
        $this->assertStringNotContainsString('requestInterceptor', $content);
    }

    #[DataProvider('provideActions')]
    public function testUnknownAudience(string $action): void
    {
        $controller = new OpenApiController($this->createGenerator(__DIR__.'/Fixtures/Invalid'));

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Unknown OpenAPI audience "partner". Declared audiences are: "default".');

        match ($action) {
            'index' => $controller->index($this->createStub(UrlGeneratorInterface::class), 'partner'),
            'jsonSchema' => $controller->jsonSchema(new Request(), 'Foo', 'partner'),
            default => $controller->{$action}('partner'),
        };
    }

    private function createGenerator(string $path, ?NullLogger $logger = null): Generators
    {
        $generator = new Generator(new ReflectionAnalyser([new AttributeAnnotationFactory()]), [], [$path], $logger);

        return new Generators(new ServiceLocator(['default' => static fn (): Generator => $generator]), 'default', ['default']);
    }
}
