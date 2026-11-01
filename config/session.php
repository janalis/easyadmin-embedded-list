<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Janalis\EasyAdminEmbeddedList\EventListener\FragmentSessionListener;
use Janalis\EasyAdminEmbeddedList\Security\StatelessListCsrfTokenManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\SameOriginCsrfTokenManager;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(FragmentSessionListener::class)->args([
        param('easyadmin_embedded_list.fragment.header'),
        service('security.token_storage')->nullOnInvalid(),
    ])->tag('kernel.event_listener', ['event' => KernelEvents::CONTROLLER]);

    // Dropped with its decorated service when CSRF protection is off.
    $services
        ->set(StatelessListCsrfTokenManager::class)
        ->decorate('security.csrf.token_manager', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->args([
            service('.inner'),
            inline_service(SameOriginCsrfTokenManager::class)->args([
                service('request_stack'),
                service('logger')->nullOnInvalid(),
            ]),
            param('easyadmin_embedded_list.session.stateless_csrf_token_ids'),
            param('easyadmin_embedded_list.session.stateless_csrf_token_prefixes'),
        ]);
};
