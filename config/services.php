<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    // One generator per audience and the "openapi.generators" registry are registered
    // by OpenApiBundle::loadExtension(), where the audiences are known.
    $container->import('services/openapi/analysers.php');
    $container->import('services/openapi/processors.php');
    $container->import('services/command.php');
    $container->import('services/controller.php');
    $container->import('services/mapping.php');
    $container->import('services/routing.php');
};
