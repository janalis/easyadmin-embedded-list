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
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[CoversClass(EasyAdminEmbeddedListBundle::class)]
#[CoversClass(FragmentListener::class)]
#[CoversClass(FragmentSessionListener::class)]
#[CoversClass(EmbeddedListConfigurator::class)]
#[CoversClass(EmbeddedListField::class)]
#[CoversClass(EmbeddedListType::class)]
#[CoversClass(StatelessListCsrfTokenManager::class)]
final class SessionTest extends ApplicationTestCase
{
    /** @var list<bool> Whether the session of each response was still open, once every listener had run. */
    private array $open = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $dispatcher = static::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(
            KernelEvents::RESPONSE,
            function (ResponseEvent $event): void {
                $this->open[] = $event->getRequest()->getSession()->isStarted();
            },
            -999,
        );
    }

    public function testAFragmentReleasesTheSessionAndTheFirewallDoesNotReopenIt(): void
    {
        $this->page('/admin/author/1/edit');
        $this->fragment('/admin/book');
        $this->page('/admin/book');

        self::assertSame([true, false, true], $this->open);
    }

    public function testTheTokensAListMintsAreCheckedByOrigin(): void
    {
        $manager = static::getContainer()->get('security.csrf.token_manager');
        self::assertInstanceOf(StatelessListCsrfTokenManager::class, $manager);

        self::assertSame('csrf-token', $manager->getToken('ea-toggle')->getValue());
        // EasyAdmin 5.10.1 and later: a toggle's id names its controller and property.
        self::assertSame(
            'csrf-token',
            $manager->getToken('ea-toggle-App\Controller\Admin\BookCrudController-published')->getValue(),
        );
        self::assertSame('csrf-token', $manager->getToken('ea-batch-action-batchDelete-App\Entity\Book')->getValue());
    }
}
