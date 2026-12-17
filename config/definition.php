<?php

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

return static function (DefinitionConfigurator $configurator): void {
    $configurator->rootNode()
        ->addDefaultsIfNotSet()
        ->children()
            ->scalarNode('default_path')
                ->defaultValue('%kernel.project_dir%/src/')
                ->info('The path of the single document. It is not used when "audiences" is set')
            ->end()
            ->arrayNode('paths')
                ->defaultValue([])
                ->info('More paths of the single document: directories and OpenAPI files')
                ->scalarPrototype()->end()
            ->end()
            ->scalarNode('default_audience')
                ->defaultNull()
                ->info('The audience of the routes and of the "openapi:export" command when none is given (default: the first audience)')
            ->end()
            ->arrayNode('audiences')
                ->info('One standalone OpenAPI document per audience. Omit it to build a single document from "default_path" and "paths"')
                ->useAttributeAsKey('name')
                ->normalizeKeys(false)
                ->arrayPrototype()
                    ->children()
                        ->arrayNode('paths')
                            ->isRequired()
                            ->requiresAtLeastOneElement()
                            ->info('The only paths of this audience: directories and OpenAPI files')
                            ->scalarPrototype()->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->booleanNode('decorators')
                ->defaultFalse()
                ->info('Send the results of the API controllers through the controller decorators, which stream the JSON response. Requires "open-solid/callable-invoker" and "symfony/json-streamer"')
            ->end()
            ->arrayNode('cache_headers')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('vary')
                        ->info('The "Vary" header of the responses that the controller decorators send')
                        ->scalarPrototype()->end()
                        ->defaultValue(['Content-Type', 'Authorization', 'Origin'])
                    ->end()
                ->end()
            ->end()
            ->arrayNode('swagger_ui')
                ->addDefaultsIfNotSet()
                ->children()
                    ->scalarNode('default_accept')
                        ->defaultValue('application/json')
                        ->info('The "Accept" header of a "Try it out" request, when Swagger UI asks for any media type. Use null to keep the header of Swagger UI')
                        ->validate()
                            ->ifTrue(static fn (mixed $value): bool => null !== $value && (!\is_string($value) || '' === trim($value)))
                            ->thenInvalid('The "openapi.swagger_ui.default_accept" option must be a media type or null, %s given.')
                        ->end()
                    ->end()
                ->end()
            ->end()
        ->end()
        ->validate()
            ->always(static function (array $config): array {
                $audiences = array_map('strval', array_keys($config['audiences']));

                foreach ($audiences as $audience) {
                    // the name is also a service id, a route parameter and a PHP argument name
                    if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $audience)) {
                        throw new InvalidConfigurationException(sprintf('The audience name "%s" is not valid. Start with a letter, then use letters, digits, "-" and "_" only.', $audience));
                    }
                }

                if ([] !== $audiences && [] !== $config['paths']) {
                    throw new InvalidConfigurationException('The "openapi" configuration cannot set the root "paths" option together with the "audiences" option. Move the paths into an audience.');
                }

                $default = $config['default_audience'];

                if (null !== $default && !in_array($default, $audiences, true)) {
                    throw new InvalidConfigurationException(sprintf(
                        'The "openapi.default_audience" option refers to the unknown audience "%s". Declared audiences are: %s.',
                        $default,
                        [] === $audiences ? '(none)' : '"'.implode('", "', $audiences).'"',
                    ));
                }

                return $config;
            })
        ->end()
    ->end();
};
