<?php

declare(strict_types=1);

use AlexandreBulete\DddAntispamBundle\Form\AntispamType;
use AlexandreBulete\DddAntispamBundle\FormTiming;
use AlexandreBulete\DddAntispamBundle\SpamGuard;
use AlexandreBulete\DddAntispamBundle\Twig\AntispamExtension;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(FormTiming::class);
    $services->set(SpamGuard::class)->arg('$recaptcha', null);
    $services->set(AntispamType::class);
    $services->set(AntispamExtension::class);
};
