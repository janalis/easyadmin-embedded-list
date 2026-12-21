<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit;

use Janalis\EasyAdminEmbeddedList\EasyAdminEmbeddedListBundle;
use Janalis\EasyAdminEmbeddedList\EventListener\FragmentListener;
use Janalis\EasyAdminEmbeddedList\EventListener\FragmentSessionListener;
use Janalis\EasyAdminEmbeddedList\Field\Configurator\EmbeddedListConfigurator;
use Janalis\EasyAdminEmbeddedList\Form\Type\EmbeddedListType;
use Janalis\EasyAdminEmbeddedList\Security\StatelessListCsrfTokenManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;

#[CoversClass(EasyAdminEmbeddedListBundle::class)]
final class EasyAdminEmbeddedListBundleTest extends TestCase
{
    public function testItsConfigurationKeyIsEasyadminEmbeddedList(): void
    {
        self::assertSame('easyadmin_embedded_list', self::extension()->getAlias());
    }

    public function testEveryOptionDefaultsAndBecomesAParameter(): void
    {
        $container = self::load([]);

        $expected = [
            'easyadmin_embedded_list.fragment.header' => 'X-EA-Fragment',
            'easyadmin_embedded_list.fragment.layout' => '@EasyAdminEmbeddedList/layout.html.twig',
            'easyadmin_embedded_list.fragment.filters' => false,
            'easyadmin_embedded_list.fragment.batch_actions' => false,
            'easyadmin_embedded_list.field.template' => '@EasyAdminEmbeddedList/crud/field/embedded_list.html.twig',
            'easyadmin_embedded_list.field.columns' => 'col-md-7 col-xxl-6',
            'easyadmin_embedded_list.inline_actions' => true,
            'easyadmin_embedded_list.session.enabled' => true,
            'easyadmin_embedded_list.session.stateless_csrf_token_ids' => ['ea-toggle'],
            'easyadmin_embedded_list.session.stateless_csrf_token_prefixes' => ['ea-toggle-', 'ea-batch-action-'],
        ];

        foreach ($expected as $name => $value) {
            self::assertSame($value, $container->getParameter($name), $name);
        }
        self::assertSame('X-EA-Fragment', self::parameter($container, 'easyadmin_embedded_list.fragment')['header']);
    }

    public function testEveryOptionCanBeSet(): void
    {
        $container = self::load([
            'fragment' => [
                'header' => 'X-List',
                'layout' => 'list.html.twig',
                'filters' => true,
                'batch_actions' => true,
            ],
            'field' => ['template' => 'count.html.twig', 'columns' => 'col-6'],
            'inline_actions' => false,
            'session' => ['stateless_csrf_token_ids' => ['a'], 'stateless_csrf_token_prefixes' => ['b-', 'c-']],
        ]);

        self::assertSame('X-List', $container->getParameter('easyadmin_embedded_list.fragment.header'));
        self::assertSame('list.html.twig', $container->getParameter('easyadmin_embedded_list.fragment.layout'));
        self::assertTrue($container->getParameter('easyadmin_embedded_list.fragment.filters'));
        self::assertTrue($container->getParameter('easyadmin_embedded_list.fragment.batch_actions'));
        self::assertSame('count.html.twig', $container->getParameter('easyadmin_embedded_list.field.template'));
        self::assertSame('col-6', $container->getParameter('easyadmin_embedded_list.field.columns'));
        self::assertFalse($container->getParameter('easyadmin_embedded_list.inline_actions'));
        self::assertSame(['a'], $container->getParameter('easyadmin_embedded_list.session.stateless_csrf_token_ids'));
        self::assertSame(
            ['b-', 'c-'],
            $container->getParameter('easyadmin_embedded_list.session.stateless_csrf_token_prefixes'),
        );
        self::assertFalse($container->hasParameter('easyadmin_embedded_list.session.stateless_csrf_token_prefixes.0'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function emptyOptions(): iterable
    {
        yield 'header' => [['fragment' => ['header' => '']]];
        yield 'layout' => [['fragment' => ['layout' => '']]];
        yield 'template' => [['field' => ['template' => '']]];
        yield 'columns' => [['field' => ['columns' => '']]];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('emptyOptions')]
    public function testANameCannotBeEmpty(array $config): void
    {
        $this->expectException(InvalidConfigurationException::class);
        self::load($config);
    }

    public function testItRegistersTheListServices(): void
    {
        $container = self::load([]);

        foreach ([
            EmbeddedListType::class,
            EmbeddedListConfigurator::class,
            FragmentListener::class,
            FragmentSessionListener::class,
            StatelessListCsrfTokenManager::class,
        ] as $id) {
            self::assertTrue($container->hasDefinition($id), $id);
        }
        self::assertSame(
            [['priority' => EmbeddedListConfigurator::PRIORITY]],
            $container->getDefinition(EmbeddedListConfigurator::class)->getTag('ea.field_configurator'),
        );
        self::assertSame(
            [['event' => 'kernel.view', 'priority' => FragmentListener::PRIORITY]],
            $container->getDefinition(FragmentListener::class)->getTag('kernel.event_listener'),
        );
    }

    public function testWithoutTheSessionOptionTheSessionServicesAreLeftOut(): void
    {
        $container = self::load(['session' => false]);

        self::assertFalse($container->getParameter('easyadmin_embedded_list.session.enabled'));
        self::assertFalse($container->hasDefinition(FragmentSessionListener::class));
        self::assertFalse($container->hasDefinition(StatelessListCsrfTokenManager::class));
        self::assertTrue($container->hasDefinition(FragmentListener::class));
    }

    public function testItServesItsScript(): void
    {
        $container = self::container();
        foreach (['framework', 'twig'] as $name) {
            $container->registerExtension(new class($name) extends Extension {
                public function __construct(
                    private readonly string $name,
                ) {}

                public function getAlias(): string
                {
                    return $this->name;
                }

                public function load(array $configs, ContainerBuilder $container): void {}
            });
        }
        $extension = self::extension();
        self::assertInstanceOf(PrependExtensionInterface::class, $extension);

        $extension->prepend($container);

        $root = \dirname(__DIR__, 2);
        self::assertSame(
            [['asset_mapper' => ['paths' => [$root . '/src/../assets' => '@janalis/easyadmin-embedded-list']]]],
            $container->getExtensionConfig('framework'),
        );
        self::assertSame([], $container->getExtensionConfig('twig'));
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function parameter(ContainerBuilder $container, string $name): array
    {
        $value = $container->getParameter($name);
        self::assertIsArray($value);

        return $value;
    }

    private static function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        return $container;
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function load(array $config): ContainerBuilder
    {
        $container = self::container();
        self::extension()->load([$config], $container);

        return $container;
    }

    private static function extension(): ExtensionInterface
    {
        $extension = new EasyAdminEmbeddedListBundle()->getContainerExtension();
        self::assertNotNull($extension);

        return $extension;
    }
}
