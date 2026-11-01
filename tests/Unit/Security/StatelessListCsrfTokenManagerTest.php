<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Security;

use Janalis\EasyAdminEmbeddedList\Security\StatelessListCsrfTokenManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Csrf\CsrfToken;

#[CoversClass(StatelessListCsrfTokenManager::class)]
final class StatelessListCsrfTokenManagerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function ids(): iterable
    {
        yield 'a listed id' => ['ea-toggle', true];
        yield 'an id with a listed prefix' => ['ea-batch-action-batchDelete-App\Entity\Post', true];
        yield 'an id with the second listed prefix' => ['list-sort', true];
        yield 'a listed id as a prefix' => ['ea-toggle-2', false];
        yield 'a prefix inside an id' => ['x-ea-batch-action-', false];
        yield 'another id' => ['ea-delete', false];
    }

    #[DataProvider('ids')]
    public function testEachOperationGoesToTheManagerOfTheId(string $id, bool $stateless): void
    {
        $inner = new RecordingManager('inner', valid: false);
        $origin = new RecordingManager('origin', valid: true);
        $manager = new StatelessListCsrfTokenManager($inner, $origin, ['ea-toggle'], ['ea-batch-action-', 'list-']);
        $expected = $stateless ? 'origin' : 'inner';

        self::assertSame($expected, $manager->getToken($id)->getValue());
        self::assertSame($expected, $manager->refreshToken($id)->getValue());
        self::assertSame($expected, $manager->removeToken($id));
        self::assertSame($stateless, $manager->isTokenValid(new CsrfToken($id, 'value')));
        $calls = $stateless ? $origin->calls : $inner->calls;
        self::assertSame(['getToken', 'refreshToken', 'removeToken', 'isTokenValid'], $calls);
        self::assertSame([], $stateless ? $inner->calls : $origin->calls);
    }
}
