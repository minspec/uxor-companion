<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Xormania\UXor\ComponentWiring;
use Xormania\UXor\Mate\Capabilities;
use Xormania\UXor\Operations;
use Xormania\UXor\ProjectDoctor;
use Xormania\UXor\ProjectInspector;
use Xormania\UXor\ReferenceBundle;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    foreach ([ReferenceBundle::class, ComponentWiring::class, ProjectInspector::class, ProjectDoctor::class, Operations::class] as $class) {
        $services->set($class)->autowire();
    }
    $services->set(Capabilities::class)->autowire()->public()->arg('$projectRoot', '%mate.root_dir%');
};
