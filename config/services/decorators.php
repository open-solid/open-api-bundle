<?php

use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiEarlyResponseDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiGetOrCreateResourceDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiPaginationDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiResponseDecorator;
use OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator\ApiVaryHeaderDecorator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

// A higher priority is nearer to the controller: the early response decorator sees the
// controller result first, and the Vary header decorator sees the final response.
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set(ApiEarlyResponseDecorator::class)
            ->args([service('type_info.resolver')])
            ->tag('callable_invoker.decorator', ['groups' => ['kernel.controller'], 'priority' => 100])

        ->set(ApiGetOrCreateResourceDecorator::class)
            ->tag('callable_invoker.decorator', ['groups' => ['kernel.controller']])

        ->set(ApiPaginationDecorator::class)
            ->tag('callable_invoker.decorator', ['groups' => ['kernel.controller']])

        ->set(ApiResponseDecorator::class)
            ->args([service('json_streamer.stream_writer')])
            ->tag('callable_invoker.decorator', ['groups' => ['kernel.controller'], 'priority' => -100])

        ->set(ApiVaryHeaderDecorator::class)
            ->args([param('openapi.cache_headers.vary')])
            ->tag('callable_invoker.decorator', ['groups' => ['kernel.controller'], 'priority' => -200])
    ;
};
