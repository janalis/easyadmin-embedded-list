<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\DependencyInjection\EasyAdminExtension;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Janalis\EasyAdminEmbeddedList\EventListener\FragmentListener;
use Janalis\EasyAdminEmbeddedList\Field\Configurator\EmbeddedListConfigurator;
use Janalis\EasyAdminEmbeddedList\Form\Type\EmbeddedListType;
use Symfony\Component\HttpKernel\KernelEvents;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services
        ->set(EmbeddedListType::class)
        ->args([
            service(AdminUrlGeneratorInterface::class),
            service(AdminControllerRegistryInterface::class),
            param('easyadmin_embedded_list.fragment.header'),
            param('easyadmin_embedded_list.inline_actions'),
            service('security.csrf.token_manager')->nullOnInvalid(),
        ])
        ->tag('form.type');

    $services->set(EmbeddedListConfigurator::class)->args([
        param('easyadmin_embedded_list.field.template'),
        param('easyadmin_embedded_list.field.columns'),
    ])->tag(EasyAdminExtension::TAG_FIELD_CONFIGURATOR, ['priority' => EmbeddedListConfigurator::PRIORITY]);

    $services->set(FragmentListener::class)->args([
        service(AdminContextProviderInterface::class),
        param('easyadmin_embedded_list.fragment.header'),
        param('easyadmin_embedded_list.fragment.layout'),
        param('easyadmin_embedded_list.fragment.filters'),
        param('easyadmin_embedded_list.fragment.batch_actions'),
    ])->tag('kernel.event_listener', ['event' => KernelEvents::VIEW, 'priority' => FragmentListener::PRIORITY]);
};
