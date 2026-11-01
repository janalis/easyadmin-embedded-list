<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\EventListener;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/** Counts the reads of the token: the lazy firewall loads the user on the first. */
final class LoggingTokenStorage implements TokenStorageInterface
{
    public int $reads = 0;

    private TokenStorage $inner;

    public function __construct()
    {
        $this->inner = new TokenStorage();
    }

    public function getToken(): ?TokenInterface
    {
        ++$this->reads;

        return $this->inner->getToken();
    }

    public function setToken(#[\SensitiveParameter] ?TokenInterface $token): void
    {
        $this->inner->setToken($token);
    }
}
