<?php

use OpenSolid\OpenApiBundle\Controller\OpenApiController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    // the default audience
    $routes
        ->add('openapi', '/')
            ->controller([OpenApiController::class, 'index'])
            ->methods(['GET'])

        ->add('openapi_yaml', '/openapi.yaml')
            ->controller([OpenApiController::class, 'yaml'])
            ->methods(['GET'])

        ->add('openapi_json', '/openapi.json')
            ->controller([OpenApiController::class, 'json'])
            ->methods(['GET'])

        ->add('openapi_json_schema', '/schema/{name}')
            ->controller([OpenApiController::class, 'jsonSchema'])
            ->methods(['GET'])
    ;

    // a named audience
    $routes
        ->add('openapi_audience_yaml', '/openapi/{audience}.yaml')
            ->controller([OpenApiController::class, 'yaml'])
            ->requirements(['audience' => '[^/.]+'])
            ->methods(['GET'])

        ->add('openapi_audience_json', '/openapi/{audience}.json')
            ->controller([OpenApiController::class, 'json'])
            ->requirements(['audience' => '[^/.]+'])
            ->methods(['GET'])

        ->add('openapi_audience_json_schema', '/openapi/{audience}/schema/{name}')
            ->controller([OpenApiController::class, 'jsonSchema'])
            ->requirements(['audience' => '[^/.]+'])
            ->methods(['GET'])

        ->add('openapi_audience', '/openapi/{audience}')
            ->controller([OpenApiController::class, 'index'])
            ->requirements(['audience' => '[^/.]+'])
            ->methods(['GET'])
    ;
};
