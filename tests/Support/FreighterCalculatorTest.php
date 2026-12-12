<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Config;
use App\Service\FreighterCalculator;
use PHPUnit\Framework\TestCase;

final class FreighterCalculatorTest extends TestCase
{
    public function testDefaultsWhenNotConfigured(): void
    {
        $calc = FreighterCalculator::fromConfig(new Config([]));

        self::assertSame(['Frachtschiff CS-25' => 25_000, 'Frachtschiff CS-250' => 250_000], $calc->capacities);
        self::assertSame(50, $calc->lootPercent);
    }

    public function testReadsConfiguration(): void
    {
        $calc = FreighterCalculator::fromConfig(new Config([
            'CARGO_SHIPS' => 'Frachtschiff CS-25:25000, Frachtschiff CS-250:250000, Kaputt, Null:0',
            'LOOT_PERCENT' => '75',
        ]));

        self::assertSame(['Frachtschiff CS-25' => 25_000, 'Frachtschiff CS-250' => 250_000], $calc->capacities);
        self::assertSame(75, $calc->lootPercent);
    }

    public function testShipsNeededForFullReport(): void
    {
        // Artos: 43.153 + 20.130 + 31.922 = 95.205, half of it = 47.602
        $calc = new FreighterCalculator(['Frachtschiff CS-25' => 25_000, 'Frachtschiff CS-250' => 250_000], 50);

        self::assertSame(47_602, $calc->loot(95_205));
        self::assertSame(['Frachtschiff CS-25' => 2, 'Frachtschiff CS-250' => 1], $calc->shipsNeeded(95_205));
        self::assertSame(['Frachtschiff CS-25' => 4, 'Frachtschiff CS-250' => 1], $calc->shipsNeeded(95_205, 100));
    }

    public function testExactCapacityNeedsNoExtraShip(): void
    {
        $calc = new FreighterCalculator(['CS-25' => 25_000], 100);

        self::assertSame(['CS-25' => 2], $calc->shipsNeeded(50_000));
        self::assertSame(['CS-25' => 3], $calc->shipsNeeded(50_001));
        self::assertSame(['CS-25' => 0], $calc->shipsNeeded(0));
    }
}
