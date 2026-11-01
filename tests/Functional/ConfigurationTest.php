<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Functional;

use Janalis\EasyAdminEmbeddedList\EasyAdminEmbeddedListBundle;
use Janalis\EasyAdminEmbeddedList\EventListener\FragmentListener;
use Janalis\EasyAdminEmbeddedList\EventListener\FragmentSessionListener;
use Janalis\EasyAdminEmbeddedList\Field\Configurator\EmbeddedListConfigurator;
use Janalis\EasyAdminEmbeddedList\Field\EmbeddedListField;
use Janalis\EasyAdminEmbeddedList\Form\Type\EmbeddedListType;
use Janalis\EasyAdminEmbeddedList\Security\StatelessListCsrfTokenManager;
use PHPUnit\Framework\Attributes\CoversClass;

/** The application with every option changed. */
#[CoversClass(EasyAdminEmbeddedListBundle::class)]
#[CoversClass(FragmentListener::class)]
#[CoversClass(FragmentSessionListener::class)]
#[CoversClass(EmbeddedListConfigurator::class)]
#[CoversClass(EmbeddedListField::class)]
#[CoversClass(EmbeddedListType::class)]
#[CoversClass(StatelessListCsrfTokenManager::class)]
final class ConfigurationTest extends ApplicationTestCase
{
    protected static function bundleConfig(): array
    {
        return [
            'fragment' => ['header' => 'X-List', 'filters' => true, 'batch_actions' => true],
            'field' => ['template' => '@EasyAdminEmbeddedList/layout.html.twig', 'columns' => 'col-4'],
            'inline_actions' => false,
            'session' => false,
        ];
    }

    public function testThePlaceholderCarriesTheConfiguredHeaderAndNoInlineActions(): void
    {
        $placeholder = $this->page('/admin/author/1/edit')->filter('div.field-embedded-list[data-src]')->first();

        self::assertSame('X-List', $placeholder->attr('data-ea-fragment-header'));
        self::assertNull($placeholder->attr('data-ea-inline-actions'));
        self::assertCount(2, $this->page('/admin/author/1/edit')->filter('.col-4 div.field-embedded-list[data-src]'));
    }

    public function testAFragmentAnswersTheConfiguredHeaderAndKeepsItsFiltersAndBatchActions(): void
    {
        $list = $this->fragment(
            '/admin/book?filters%5Bauthor%5D%5Bcomparison%5D=%3D&filters%5Bauthor%5D%5Bvalue%5D=1',
            'X-List',
        );

        self::assertStringNotContainsString('<html', (string) $this->client->getResponse()->getContent());
        self::assertCount(1, $list->filter('#modal-filters'));
        self::assertCount(3, $list->filter('.form-batch-checkbox'));
        self::assertCount(0, $list->filter('form#action-confirmation-form'));

        $this->fragment('/admin/book');
        self::assertStringContainsString('<html', (string) $this->client->getResponse()->getContent());
    }

    public function testTheSessionIsLeftAlone(): void
    {
        $container = static::getContainer();

        self::assertFalse($container->has(FragmentSessionListener::class));
        self::assertNotInstanceOf(StatelessListCsrfTokenManager::class, $container->get('security.csrf.token_manager'));
    }
}
