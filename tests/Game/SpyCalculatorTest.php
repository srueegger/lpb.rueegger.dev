<?php

declare(strict_types=1);

namespace Tests\Game;

use App\Game\SpyCalculator;
use PHPUnit\Framework\TestCase;

final class SpyCalculatorTest extends TestCase
{
    public function testProbeBonusTable(): void
    {
        self::assertSame(0, SpyCalculator::probeBonus(1));
        self::assertSame(1, SpyCalculator::probeBonus(2));
        self::assertSame(1, SpyCalculator::probeBonus(3));
        self::assertSame(2, SpyCalculator::probeBonus(4));
        self::assertSame(3, SpyCalculator::probeBonus(15));
        self::assertSame(4, SpyCalculator::probeBonus(16));
        self::assertSame(8, SpyCalculator::probeBonus(280));
        self::assertSame(9, SpyCalculator::probeBonus(512));
    }

    public function testEqualTechQuickReferenceFromWiki(): void
    {
        self::assertSame(
            ['buildings' => 1, 'fleet' => 2, 'defense' => 16, 'research' => 32],
            SpyCalculator::probesPerSection(7, 7)
        );
    }

    public function testHigherOwnTechNeedsFewerProbes(): void
    {
        // Report fixture: 8 (own) vs 6 (target)
        self::assertSame(
            ['buildings' => 1, 'fleet' => 1, 'defense' => 4, 'research' => 8],
            SpyCalculator::probesPerSection(8, 6)
        );
        // Report fixture: 8 (own) vs 10 (target)
        self::assertSame(
            ['buildings' => 4, 'fleet' => 8, 'defense' => 64, 'research' => 128],
            SpyCalculator::probesPerSection(8, 10)
        );
    }

    public function testWikiExamples(): void
    {
        self::assertContains('research', SpyCalculator::visibleSections(7, 7, 280));
        $tenProbes = SpyCalculator::visibleSections(7, 6, 10);
        self::assertContains('defense', $tenProbes);
        self::assertNotContains('research', $tenProbes);
        self::assertContains('research', SpyCalculator::visibleSections(7, 6, 67));
    }
}
