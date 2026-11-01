<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\EventListener;

use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Saves the session of a fragment GET as soon as the firewall has loaded the user.
 *
 * A page fetches each of its lists as a request of its own, all on one session. Where the session storage locks
 * the session from start to save, those requests run one after another. A fragment only reads the session, so it
 * can release it before its controller runs.
 */
final readonly class FragmentSessionListener
{
    public function __construct(
        private string $header,
        private ?TokenStorageInterface $tokenStorage = null,
    ) {}

    public function __invoke(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if (
            !$event->isMainRequest()
            || !$request->isMethodSafe()
            || '1' !== $request->headers->get($this->header)
            || !$request->hasSession()
        ) {
            return;
        }

        // The firewall is lazy: load the token while the session is still open.
        $this->tokenStorage?->getToken();

        $session = $request->getSession();
        if (!$session->isStarted()) {
            return;
        }

        $session->save();
        // The security ContextListener would reopen the session on the response to store the token it read,
        // taking the lock again and writing that token over a concurrent sign-in. Security::logout() drops the
        // attribute for the same reason.
        $request->attributes->remove('_security_firewall_run');
    }
}
