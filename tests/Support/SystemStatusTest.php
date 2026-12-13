<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Service\SystemImporter;
use PHPUnit\Framework\TestCase;

final class SystemStatusTest extends TestCase
{
    /** @return iterable<string, array{?string, ?string, ?string}> */
    public static function cases(): iterable
    {
        yield 'neu inaktiv' => [null, 'inactive', 'inactive'];
        yield 'Urlaub vorbei' => ['vacation', null, 'active'];
        yield 'nicht mehr inaktiv' => ['inactive', null, 'active'];
        yield 'unbekannt bleibt unbekannt' => [null, null, null];
        yield 'aktiv bleibt' => ['active', null, 'active'];
        yield 'abgefarmt bleibt' => ['farmed', 'inactive', 'farmed'];
        yield 'abgefarmt bleibt ohne Kürzel' => ['farmed', null, 'farmed'];
        yield 'aktiv geht in Urlaub' => ['active', 'vacation', 'vacation'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('cases')]
    public function testStatusAfterScan(?string $current, ?string $fromScan, ?string $expected): void
    {
        self::assertSame($expected, SystemImporter::statusAfterScan($current, $fromScan));
    }
}
