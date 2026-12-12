<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Minspec\UXor\ComponentWiring;
use Minspec\UXor\Mate\Capabilities;
use Minspec\UXor\Operations;
use Minspec\UXor\ProjectDoctor;
use Minspec\UXor\ProjectInspector;
use Minspec\UXor\ReferenceBundle;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    foreach ([ReferenceBundle::class, ComponentWiring::class, ProjectInspector::class, ProjectDoctor::class, Operations::class] as $class) {
        $services->set($class)->autowire();
    }
    $services->set(Capabilities::class)->autowire()->public()->arg('$projectRoot', '%mate.root_dir%');
};
