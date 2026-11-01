<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\EventListener;

use Janalis\EasyAdminEmbeddedList\EventListener\FragmentSessionListener;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

#[CoversClass(FragmentSessionListener::class)]
final class FragmentSessionListenerTest extends TestCase
{
    public function testAFragmentGetLoadsTheUserThenSavesTheSessionAndKeepsTheFirewallFromReopeningIt(): void
    {
        $storage = new LoggingTokenStorage();
        $request = self::request();
        $session = $request->getSession();
        $session->start();
        $session->set('kept', 'yes');

        new FragmentSessionListener('X-List', $storage)(self::event($request));

        self::assertSame(1, $storage->reads);
        self::assertFalse($session->isStarted());
        self::assertFalse($request->attributes->has('_security_firewall_run'));
        self::assertSame('yes', $session->get('kept'));
    }

    public function testASessionNeverStartedIsLeftAlone(): void
    {
        $request = self::request();

        new FragmentSessionListener('X-List')(self::event($request));

        self::assertFalse($request->getSession()->isStarted());
        self::assertTrue($request->attributes->has('_security_firewall_run'));
    }

    /**
     * @return iterable<string, array{Request, int}>
     */
    public static function otherRequests(): iterable
    {
        yield 'a sub-request' => [self::request(), HttpKernelInterface::SUB_REQUEST];
        yield 'a POST' => [self::request(method: 'POST'), HttpKernelInterface::MAIN_REQUEST];
        yield 'no header' => [self::request(header: null), HttpKernelInterface::MAIN_REQUEST];
        yield 'another header value' => [self::request(header: '0'), HttpKernelInterface::MAIN_REQUEST];
        yield 'the default header' => [self::request(name: 'X-EA-Fragment'), HttpKernelInterface::MAIN_REQUEST];
        yield 'no session' => [self::request(session: false), HttpKernelInterface::MAIN_REQUEST];
    }

    #[DataProvider('otherRequests')]
    public function testAnyOtherRequestKeepsItsSession(Request $request, int $type): void
    {
        $storage = new LoggingTokenStorage();
        if ($request->hasSession()) {
            $request->getSession()->start();
        }

        new FragmentSessionListener('X-List', $storage)(self::event($request, $type));

        self::assertSame(0, $storage->reads);
        self::assertTrue($request->attributes->has('_security_firewall_run'));
        self::assertTrue(!$request->hasSession() || $request->getSession()->isStarted());
    }

    private static function request(
        string $method = 'GET',
        ?string $header = '1',
        string $name = 'X-List',
        bool $session = true,
    ): Request {
        $request = Request::create('/admin/post', $method);
        if (null !== $header) {
            $request->headers->set($name, $header);
        }
        if ($session) {
            $request->setSession(new Session(new MockArraySessionStorage()));
        }
        $request->attributes->set('_security_firewall_run', '_security_main');

        return $request;
    }

    private static function event(Request $request, int $type = HttpKernelInterface::MAIN_REQUEST): ControllerEvent
    {
        $kernel = new class implements HttpKernelInterface {
            public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = true): never
            {
                throw new \LogicException('Not handled.');
            }
        };

        return new ControllerEvent($kernel, static fn(): null => null, $request, $type);
    }
}
