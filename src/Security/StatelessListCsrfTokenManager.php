<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Security;

use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Checks the CSRF tokens a list mints on each render (its boolean toggles, its batch actions) by origin instead
 * of storing them in the session, which a fragment has already released ({@see FragmentSessionListener}).
 *
 * `framework.csrf_protection.stateless_token_ids` takes exact ids only, and a batch action's id carries the action
 * and the entity (`ea-batch-action-batchDelete-App\Entity\Post`), hence the prefixes. Every other id goes to the
 * decorated manager.
 */
final readonly class StatelessListCsrfTokenManager implements CsrfTokenManagerInterface
{
    /**
     * @param list<string> $ids
     * @param list<string> $prefixes
     */
    public function __construct(
        private CsrfTokenManagerInterface $inner,
        private CsrfTokenManagerInterface $stateless,
        private array $ids,
        private array $prefixes,
    ) {}

    public function getToken(string $tokenId): CsrfToken
    {
        return $this->managerFor($tokenId)->getToken($tokenId);
    }

    public function refreshToken(string $tokenId): CsrfToken
    {
        return $this->managerFor($tokenId)->refreshToken($tokenId);
    }

    public function removeToken(string $tokenId): ?string
    {
        return $this->managerFor($tokenId)->removeToken($tokenId);
    }

    public function isTokenValid(#[\SensitiveParameter] CsrfToken $token): bool
    {
        return $this->managerFor($token->getId())->isTokenValid($token);
    }

    private function managerFor(string $tokenId): CsrfTokenManagerInterface
    {
        if (\in_array($tokenId, $this->ids, true)) {
            return $this->stateless;
        }
        foreach ($this->prefixes as $prefix) {
            if (str_starts_with($tokenId, $prefix)) {
                return $this->stateless;
            }
        }

        return $this->inner;
    }
}
