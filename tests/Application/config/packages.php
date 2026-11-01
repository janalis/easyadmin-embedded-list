<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Psr\Log\NullLogger;
use Symfony\Component\Security\Core\User\InMemoryUser;

return static function (ContainerConfigurator $container): void {
    $test = 'test' === $container->env();
    // The default logger writes to stderr, in the middle of PHPUnit's output.
    $container->services()->set('logger', NullLogger::class);
    $container->extension('framework', [
        'secret' => 'easyadmin-embedded-list',
        'test' => $test,
        'http_method_override' => false,
        'handle_all_throwables' => true,
        'php_errors' => ['log' => true],
        'session' => $test
            ? ['storage_factory_id' => 'session.storage.factory.mock_file']
            : ['handler_id' => 'session.handler.native_file', 'save_path' => '%kernel.cache_dir%/../sessions'],
        'csrf_protection' => true,
        'router' => ['utf8' => true],
        'form' => ['enabled' => true],
        'assets' => ['enabled' => true],
        'asset_mapper' => ['paths' => [], 'server' => true],
    ]);
    $container->extension('security', [
        'password_hashers' => [InMemoryUser::class => 'plaintext'],
        'providers' => [
            'users' => ['memory' => ['users' => ['admin' => ['password' => 'admin', 'roles' => ['ROLE_ADMIN']]]]],
        ],
        'firewalls' => [
            'main' => ['lazy' => true, 'provider' => 'users', 'http_basic' => null, 'logout' => ['path' => '/logout']],
        ],
        'access_control' => [['path' => '^/admin', 'roles' => 'ROLE_ADMIN']],
    ]);
    $container->extension('twig', ['default_path' => '%kernel.project_dir%/templates', 'strict_variables' => true]);
    $container->extension('twig_component', ['anonymous_template_directory' => 'components']);
    $container->extension('doctrine', [
        'dbal' => ['driver' => 'pdo_sqlite', 'path' => '%app.database%'],
        'orm' => [
            'mappings' => [
                'App' => [
                    'type' => 'attribute',
                    'is_bundle' => false,
                    'dir' => '%kernel.project_dir%/src/Entity',
                    'prefix' => 'Janalis\EasyAdminEmbeddedList\Tests\Application\Entity',
                ],
            ],
        ],
    ]);
};
