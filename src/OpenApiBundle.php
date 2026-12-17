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

namespace OpenSolid\OpenApiBundle;

use OpenApi\Analysers\AnalyserInterface;
use OpenSolid\CallableInvoker\Decorator\CallableDecoratorInterface;
use OpenSolid\OpenApiBundle\DependencyInjection\Compiler\SerializerMappingPass;
use OpenSolid\OpenApiBundle\DependencyInjection\Compiler\TrackPathsPass;
use OpenSolid\OpenApiBundle\DependencyInjection\Compiler\ValidatorMappingPass;
use OpenSolid\OpenApiBundle\OpenApi\Processor\ProcessorInterface;
use OpenSolid\OpenApiBundle\OpenApi\Resolver\PathParameterSchemaResolverInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\JsonStreamer\StreamWriterInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_locator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

class OpenApiBundle extends AbstractBundle
{
    /**
     * The audience of the single document, when the configuration has no "audiences" option.
     */
    public const DEFAULT_AUDIENCE = 'default';

    protected string $extensionAlias = 'openapi';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->import('../config/definition.php');
    }

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new ValidatorMappingPass());
        $container->addCompilerPass(new SerializerMappingPass());
        $container->addCompilerPass(new TrackPathsPass(), PassConfig::TYPE_AFTER_REMOVING);
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->prependExtensionConfig('framework', [
            'exceptions' => [
                ValidationFailedException::class => ['status_code' => 422],
            ],
        ]);

        // the controller decorators stream the JSON responses
        foreach ($builder->getExtensionConfig('openapi') as $config) {
            if (true === ($config['decorators'] ?? false) && interface_exists(StreamWriterInterface::class)) {
                $builder->prependExtensionConfig('framework', ['json_streamer' => ['enabled' => true]]);

                break;
            }
        }
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $audiences = self::audiences($config);
        $defaultAudience = $config['default_audience'] ?? array_key_first($audiences);

        $container->parameters()
            // every path of every audience
            ->set('openapi_paths', array_values(array_unique(array_merge(...array_values($audiences)))))
            ->set('openapi.default_audience', $defaultAudience)
            ->set('openapi.audiences', array_keys($audiences))
            ->set('openapi.cache_headers.vary', $config['cache_headers']['vary'])
            ->set('openapi.swagger_ui.default_accept', $config['swagger_ui']['default_accept'])
        ;

        $container->import('../config/services.php');

        $this->registerGenerators($container, $audiences, $defaultAudience, [] === $config['audiences']);

        if ($config['decorators']) {
            if (!interface_exists(CallableDecoratorInterface::class)) {
                throw new LogicException('The "openapi.decorators" option requires the callable invoker. Try running "composer require open-solid/callable-invoker".');
            }

            if (!interface_exists(StreamWriterInterface::class)) {
                throw new LogicException('The "openapi.decorators" option requires the JSON streamer. Try running "composer require symfony/json-streamer".');
            }

            $container->import('../config/services/decorators.php');
        }

        $builder->registerForAutoconfiguration(ProcessorInterface::class)
            ->addTag('openapi.processor');

        $builder->registerForAutoconfiguration(PathParameterSchemaResolverInterface::class)
            ->addTag('openapi.path_parameter_schema_resolver');
    }

    /**
     * Normalizes the two configuration forms into the paths of each audience.
     *
     * @return non-empty-array<string, list<string>>
     */
    private static function audiences(array $config): array
    {
        $defaultSpec = \dirname(__DIR__).'/config/openapi/default.yaml';

        if ([] === $config['audiences']) {
            return [self::DEFAULT_AUDIENCE => [$config['default_path'], ...$config['paths'], $defaultSpec]];
        }

        $audiences = [];
        foreach ($config['audiences'] as $audience => $audienceConfig) {
            $audiences[(string) $audience] = [...$audienceConfig['paths'], $defaultSpec];
        }

        return $audiences;
    }

    /**
     * Registers one generator per audience, and the registry that holds all of them.
     *
     * @param non-empty-array<string, list<string>> $audiences
     * @param bool                                  $single    true when the configuration has no "audiences" option
     */
    private function registerGenerators(ContainerConfigurator $container, array $audiences, string $defaultAudience, bool $single): void
    {
        $services = $container->services();
        $locator = [];
        $arguments = [];

        foreach ($audiences as $audience => $paths) {
            $services->set('openapi.generator.'.$audience, Generator::class)
                ->args([
                    service(AnalyserInterface::class),
                    tagged_iterator('openapi.processor'),
                    // the single document keeps the "openapi_paths" parameter, which an application can change
                    $single ? param('openapi_paths') : $paths,
                ]);

            // "Generator $partnerGenerator" autowires the generator of the "partner" audience
            $argument = self::camelCase($audience).'Generator';

            if (isset($arguments[$argument])) {
                throw new InvalidArgumentException(\sprintf('The audiences "%s" and "%s" have the same autowiring argument, "$%s". Change the name of one of them.', $arguments[$argument], $audience, $argument));
            }

            $arguments[$argument] = $audience;
            $services->alias(Generator::class.' $'.$argument, 'openapi.generator.'.$audience);

            $locator[$audience] = service('openapi.generator.'.$audience);
        }

        $services->set('openapi.generators', Generators::class)
            ->args([service_locator($locator), $defaultAudience, array_keys($audiences)]);
        $services->alias(Generators::class, 'openapi.generators');

        $services->alias('openapi.generator', 'openapi.generator.'.$defaultAudience);
        $services->alias(Generator::class, 'openapi.generator');
    }

    private static function camelCase(string $audience): string
    {
        return lcfirst(str_replace(['-', '_'], '', ucwords($audience, '-_')));
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
