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

#[CoversClass(EasyAdminEmbeddedListBundle::class)]
#[CoversClass(FragmentListener::class)]
#[CoversClass(FragmentSessionListener::class)]
#[CoversClass(EmbeddedListConfigurator::class)]
#[CoversClass(EmbeddedListField::class)]
#[CoversClass(EmbeddedListType::class)]
#[CoversClass(StatelessListCsrfTokenManager::class)]
final class EmbeddedListTest extends ApplicationTestCase
{
    public function testTheEditFormHoldsAPlaceholderPerListWithTheFilteredIndexUrl(): void
    {
        $page = $this->page('/admin/author/1/edit');

        self::assertSame(
            [
                'books' => 'http://localhost/admin/book?filters%5Bauthor%5D%5Bcomparison%5D=%3D&filters%5Bauthor%5D%5Bvalue%5D=1',
                'reviews' => 'http://localhost/admin/review?filters%5Bauthor%5D%5Bcomparison%5D=%3D&filters%5Bauthor%5D%5Bvalue%5D=1',
            ],
            $this->lists($page),
        );
        $placeholder = $page->filter('div.field-embedded-list[data-src]')->first();
        self::assertSame('', $placeholder->html());
        self::assertSame('X-EA-Fragment', $placeholder->attr('data-ea-fragment-header'));
        self::assertNotNull($placeholder->attr('data-ea-inline-actions'));
        self::assertCount(1, $page->filter('script[type="module"][src*="easyadmin-embedded-list/embedded-list"]'));
    }

    public function testAListIsReadOnlyAndSavingTheFormKeepsTheCollection(): void
    {
        $page = $this->page('/admin/author/1/edit');
        $form = $page->filter('form#edit-Author-form')->form(['Author[name]' => 'Ada Lovelace']);

        $this->client->submit($form);

        self::assertResponseRedirects();
        $books = $this->fragment($this->lists($this->page('/admin/author/1/edit'))['books']);
        self::assertCount(3, $books->filter('tbody tr[data-id]'));
    }

    public function testANewEntityHasNoList(): void
    {
        self::assertSame([], $this->lists($this->page('/admin/author/new')));
    }

    public function testTheIndexShowsTheSizeOfTheCollection(): void
    {
        $page = $this->page('/admin/author');

        // Each author's books, then reviews.
        self::assertSame(
            ['5', '5', '1', '0'],
            $page->filter('td.field-embedded-list')->each(static fn($cell): string => trim($cell->text())),
        );
    }

    public function testAFragmentIsTheListAloneWithoutAFormOrTheModalsOfThePage(): void
    {
        $list = $this->fragment($this->lists($this->page('/admin/author/1/edit'))['books']);

        $this->assertNoLayout();
        self::assertCount(0, $list->filter('form, #modal-action-confirmation, #modal-filters, #modal-batch-action'));
        self::assertCount(0, $list->filter('.batch-actions, .action-filters, .form-batch-checkbox'));
        self::assertSame(
            ['Analytical Engine', 'Bernoulli Numbers', 'Calculus'],
            $list->filter('tbody tr[data-id] td.field-text')->each(static fn($cell): string => trim($cell->text())),
        );
        self::assertCount(1, $list->filter('.action-delete[data-action-confirmation="true"]')->first());
    }

    /**
     * EasyAdmin checks a delete against `ea-delete-<crud-controller-fqcn>`: the page's confirmation form carries the
     * edited entity's controller's token, the placeholder the one of the listed entities' controller.
     */
    public function testARowDeletesWithTheTokenOfItsListNotTheOneOfThePage(): void
    {
        $page = $this->page('/admin/author/1/edit');
        $listToken = (string) $page->filter('div.field-embedded-list[data-src]')->first()->attr('data-ea-delete-token');
        $pageToken = (string) $page->filter('#action-confirmation-form input[name="token"]')->attr('value');
        self::assertNotSame('', $listToken);
        self::assertNotSame($pageToken, $listToken);
        $url = $this->lists($page)['books'];
        $delete = (string) $this->fragment($url)->filter('tbody tr[data-id="1"] .action-delete')->attr('formaction');

        $this->client->request('POST', $delete, ['token' => $pageToken]);
        self::assertSame(['1', '2', '3'], $this->rowIds($url));

        $this->client->request('POST', $delete, ['token' => $listToken]);
        // The list shows three rows a page: the author's fourth book moves up.
        self::assertSame(['2', '3', '4'], $this->rowIds($url));
    }

    /**
     * @return list<string>
     */
    private function rowIds(string $url): array
    {
        return $this
            ->fragment($url)
            ->filter('tbody tr[data-id]')
            ->each(static fn($row): string => (string) $row->attr('data-id'));
    }

    public function testAListUrlOpenedOnItsOwnIsTheFullPage(): void
    {
        $page = $this->page($this->lists($this->page('/admin/author/1/edit'))['books']);

        self::assertCount(1, $page->filter('body.ea-index'));
        self::assertCount(1, $page->filter('form#action-confirmation-form'));
        self::assertCount(1, $page->filter('.action-filters'));
    }

    public function testAComputedCollectionListsTheEntitiesOfItsFilter(): void
    {
        $list = $this->fragment($this->lists($this->page('/admin/author/2/edit'))['reviews']);

        self::assertCount(0, $list->filter('tbody tr[data-id]'));
    }

    public function testAFragmentOfAnotherActionOnlyLosesTheLayout(): void
    {
        $detail = $this->fragment('/admin/book/1');

        $this->assertNoLayout();
        self::assertStringContainsString('Analytical Engine', $detail->text());
        self::assertCount(1, $detail->filter('form#action-confirmation-form'));
    }

    /** DomCrawler wraps a fragment in <html> and <body>, so the response is read as it is. */
    private function assertNoLayout(): void
    {
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('<html', $html);
        self::assertStringNotContainsString('<body', $html);
        self::assertStringNotContainsString('id="main-menu"', $html);
    }

    public function testAFormWithErrorsKeepsItsStatus(): void
    {
        $this->client->request(
            'POST',
            '/admin/author/1/edit',
            ['Author' => ['name' => '']],
            server: ['HTTP_X_EA_FRAGMENT' => '1'],
        );

        self::assertResponseStatusCodeSame(422);
    }
}
