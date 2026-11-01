<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Security;

use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** A token manager that answers with its name and records the operations it was asked for. */
final class RecordingManager implements CsrfTokenManagerInterface
{
    /** @var list<string> */
    public array $calls = [];

    public function __construct(
        private readonly string $name,
        private readonly bool $valid,
    ) {}

    public function getToken(string $tokenId): CsrfToken
    {
        $this->calls[] = 'getToken';

        return new CsrfToken($tokenId, $this->name);
    }

    public function refreshToken(string $tokenId): CsrfToken
    {
        $this->calls[] = 'refreshToken';

        return new CsrfToken($tokenId, $this->name);
    }

    public function removeToken(string $tokenId): ?string
    {
        $this->calls[] = 'removeToken';

        return $this->name;
    }

    public function isTokenValid(#[\SensitiveParameter] CsrfToken $token): bool
    {
        $this->calls[] = 'isTokenValid';

        return $this->valid;
    }
}
