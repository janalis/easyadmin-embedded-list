<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Application;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle;
use Janalis\EasyAdminEmbeddedList\EasyAdminEmbeddedListBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Twig\Extra\TwigExtraBundle\TwigExtraBundle;

/**
 * An EasyAdmin application with authors and their books, on SQLite. The functional tests boot it with a bundle
 * configuration of their own; the browser tests run it under PHP's built-in server.
 */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $bundleConfig
     */
    public function __construct(
        string $environment,
        bool $debug,
        private readonly array $bundleConfig = [],
    ) {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SecurityBundle();
        yield new TwigBundle();
        yield new TwigExtraBundle();
        yield new TwigComponentBundle();
        yield new DoctrineBundle();
        yield new EasyAdminBundle();
        yield new EasyAdminEmbeddedListBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__ . '/..';
    }

    public function getCacheDir(): string
    {
        return $this->getVarDir() . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->getVarDir() . '/log';
    }

    /**
     * One directory per environment and bundle configuration, so that each test configuration has its container,
     * and per parallel test process (Infection's `TEST_TOKEN`), so that each has its database.
     */
    public function getVarDir(): string
    {
        $token = $_SERVER['TEST_TOKEN'] ?? getenv('TEST_TOKEN');

        return (
            \dirname(__DIR__, 3)
            . '/var/application/'
            . $this->environment
            . '-'
            . hash('xxh128', serialize($this->bundleConfig))
            . (\is_string($token) && '' !== $token ? '-t' . $token : '')
        );
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->import(__DIR__ . '/../config/packages.php');
        $container->extension('easyadmin_embedded_list', $this->bundleConfig);
        $container->parameters()->set('app.database', $this->getVarDir() . '/app.sqlite');
        $container
            ->services()
            ->defaults()
            ->autowire()
            ->autoconfigure()
            ->load(__NAMESPACE__ . '\\', __DIR__ . '/')
            ->exclude([__DIR__ . '/Kernel.php', __DIR__ . '/Entity/']);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(__DIR__ . '/Controller/', 'attribute');
        $routes->import('.', 'easyadmin.routes');
        $routes->add('logout', '/logout');
    }
}
