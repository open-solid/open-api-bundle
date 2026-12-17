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

namespace OpenSolid\Tests\OpenApiBundle\Unit\DependencyInjection;

use OpenSolid\CallableInvoker\Decorator\CallableDecoratorInterface;
use OpenSolid\OpenApiBundle\Controller\OpenApiController;
use OpenSolid\OpenApiBundle\Generator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiResponseDecorator;
use OpenSolid\OpenApiBundle\OpenApiBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\LogicException;

class ConfigurationTest extends TestCase
{
    public function testDefaults(): void
    {
        $this->assertSame([
            'default_path' => '%kernel.project_dir%/src/',
            'paths' => [],
            'default_audience' => null,
            'audiences' => [],
            'decorators' => false,
            'cache_headers' => ['vary' => ['Content-Type', 'Authorization', 'Origin']],
            'swagger_ui' => ['default_accept' => 'application/json'],
        ], $this->process([]));
    }

    public static function provideDefaultAccepts(): iterable
    {
        yield 'default' => [[], 'application/json'];
        yield 'no options' => [['swagger_ui' => null], 'application/json'];
        yield 'another media type' => [['swagger_ui' => ['default_accept' => 'application/xml']], 'application/xml'];
        yield 'null' => [['swagger_ui' => ['default_accept' => null]], null];
    }

    #[DataProvider('provideDefaultAccepts')]
    public function testSwaggerUiDefaultAccept(array $config, ?string $expected): void
    {
        $this->assertSame($expected, $this->process($config)['swagger_ui']['default_accept']);

        $container = $this->load($config);

        $this->assertSame($expected, $container->getParameter('openapi.swagger_ui.default_accept'));
        $this->assertSame('%openapi.swagger_ui.default_accept%', $container->getDefinition(OpenApiController::class)->getArgument('$defaultAccept'));
        $this->assertCount(2, $container->getDefinition(OpenApiController::class)->getArguments());
    }

    public function testAudiences(): void
    {
        $config = $this->process([
            'default_audience' => 'partner-v2',
            'audiences' => [
                'store' => ['paths' => ['src/Store']],
                'partner-v2' => ['paths' => ['src/Partner', 'partner.yaml']],
            ],
        ]);

        $this->assertSame('partner-v2', $config['default_audience']);
        $this->assertSame([
            'store' => ['paths' => ['src/Store']],
            'partner-v2' => ['paths' => ['src/Partner', 'partner.yaml']],
        ], $config['audiences']);
    }

    public static function provideInvalidConfigs(): iterable
    {
        yield 'audience name' => [
            ['audiences' => ['partner.v2' => ['paths' => ['src']]]],
            'The audience name "partner.v2" is not valid. Start with a letter, then use letters, digits, "-" and "_" only.',
        ];
        // PHP changes such a name to an integer key, and no argument name can start with a digit
        yield 'audience name of digits' => [
            ['audiences' => ['2024' => ['paths' => ['src']], 'v2' => ['paths' => ['src']]]],
            'The audience name "2024" is not valid.',
        ];
        yield 'audience name that starts with a digit' => [
            ['audiences' => ['2-partner' => ['paths' => ['src']]]],
            'The audience name "2-partner" is not valid.',
        ];
        yield 'audience without paths' => [
            ['audiences' => ['partner' => ['paths' => []]]],
            'The path "openapi.audiences.partner.paths" should have at least 1 element(s) defined.',
        ];
        yield 'root paths with audiences' => [
            ['paths' => ['spec.yaml'], 'audiences' => ['partner' => ['paths' => ['src']]]],
            'The "openapi" configuration cannot set the root "paths" option together with the "audiences" option. Move the paths into an audience.',
        ];
        yield 'unknown default audience' => [
            ['default_audience' => 'store', 'audiences' => ['partner' => ['paths' => ['src']], 'admin' => ['paths' => ['src']]]],
            'The "openapi.default_audience" option refers to the unknown audience "store". Declared audiences are: "partner", "admin".',
        ];
        yield 'empty default accept' => [
            ['swagger_ui' => ['default_accept' => '']],
            'The "openapi.swagger_ui.default_accept" option must be a media type or null, "" given.',
        ];
        yield 'default accept that is not a string' => [
            ['swagger_ui' => ['default_accept' => true]],
            'The "openapi.swagger_ui.default_accept" option must be a media type or null, true given.',
        ];
        yield 'default audience without audiences' => [
            ['default_audience' => 'store'],
            'The "openapi.default_audience" option refers to the unknown audience "store". Declared audiences are: (none).',
        ];
    }

    #[DataProvider('provideInvalidConfigs')]
    public function testInvalidConfig(array $config, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);

        $this->process($config);
    }

    public function testSingleDocumentReadsThePathsParameter(): void
    {
        $container = $this->load([]);

        $this->assertSame('%openapi_paths%', $container->getDefinition('openapi.generator.default')->getArgument(2));
        $this->assertSame('%kernel.project_dir%/src/', $container->getParameter('openapi_paths')[0]);
        $this->assertSame('openapi.generator.default', (string) $container->getAlias('openapi.generator'));
        $this->assertSame(['default'], $container->getParameter('openapi.audiences'));
    }

    public function testEachAudienceHasItsGenerator(): void
    {
        $container = $this->load(['audiences' => [
            'store' => ['paths' => ['src/Store']],
            'partner-v2' => ['paths' => ['src/Partner']],
        ]]);

        $this->assertSame('src/Partner', $container->getDefinition('openapi.generator.partner-v2')->getArgument(2)[0]);
        $this->assertSame('openapi.generator.partner-v2', (string) $container->getAlias(Generator::class.' $partnerV2Generator'));
        $this->assertSame('openapi.generator.store', (string) $container->getAlias('openapi.generator'));
        $this->assertSame(['src/Store', \dirname(__DIR__, 3).'/config/openapi/default.yaml', 'src/Partner'], $container->getParameter('openapi_paths'));
    }

    public function testAudiencesWithTheSameAutowiringArgument(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The audiences "foo-bar" and "foo_bar" have the same autowiring argument, "$fooBarGenerator". Change the name of one of them.');

        $this->load(['audiences' => [
            'foo-bar' => ['paths' => ['src']],
            'foo_bar' => ['paths' => ['src']],
        ]]);
    }

    public function testDecoratorsRequireThePackages(): void
    {
        if (interface_exists(CallableDecoratorInterface::class)) {
            $this->assertTrue($this->load(['decorators' => true])->hasDefinition(ApiResponseDecorator::class));

            return;
        }

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The "openapi.decorators" option requires the callable invoker.');

        $this->load(['decorators' => true]);
    }

    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        (new OpenApiBundle())->getContainerExtension()->load([$config], $container);

        return $container;
    }

    private function process(array $config): array
    {
        $configuration = (new OpenApiBundle())->getContainerExtension()->getConfiguration([], new ContainerBuilder());

        return (new Processor())->processConfiguration($configuration, [$config]);
    }
}
