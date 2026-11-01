<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Command\SetupCommand;
use Janalis\EasyAdminEmbeddedList\Tests\Application\Kernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Boots the EasyAdmin test application with the bundle configuration of {@see bundleConfig()}, on a fresh database:
 * Ada (author 1) with five books and a review of each, Grace (author 2) with one book.
 */
abstract class ApplicationTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    /** The exception handler before the kernel booted: Symfony 7.4's first releases leave their own installed. */
    private mixed $exceptionHandler = null;

    /**
     * @return array<string, mixed>
     */
    protected static function bundleConfig(): array
    {
        return [];
    }

    /**
     * @param array<array-key, mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new Kernel('test', false, static::bundleConfig());
    }

    protected function setUp(): void
    {
        $this->exceptionHandler = self::currentExceptionHandler();
        $this->client = static::createClient([], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'admin']);
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        new SetupCommand($entityManager)->setUp();
        $entityManager->clear();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        // Bounded: a handler that cannot be removed must not loop forever.
        for ($i = 0; $i < 8 && self::currentExceptionHandler() !== $this->exceptionHandler; ++$i) {
            restore_exception_handler();
        }
    }

    private static function currentExceptionHandler(): mixed
    {
        $handler = set_exception_handler(null);
        set_exception_handler($handler);

        return $handler;
    }

    protected function page(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    protected function fragment(string $url, string $header = 'X-EA-Fragment'): Crawler
    {
        $crawler = $this->client->request('GET', $url, server: [
            'HTTP_' . strtoupper(str_replace('-', '_', $header)) => '1',
        ]);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * @return array<string, string> The `data-src` of each list of the page, by the property it lists.
     */
    protected function lists(Crawler $page): array
    {
        $lists = [];
        foreach ($page->filter('div.field-embedded-list[data-src]') as $element) {
            self::assertInstanceOf(\DOMElement::class, $element);
            $url = $element->getAttribute('data-src');
            $lists[str_contains($url, '/admin/book') ? 'books' : 'reviews'] = $url;
        }

        return $lists;
    }
}
