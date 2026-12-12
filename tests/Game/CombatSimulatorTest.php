<?php

declare(strict_types=1);

namespace Tests\Game;

use App\Game\CombatSimulator;
use App\Game\Research;
use App\Game\UnitCatalog;
use PHPUnit\Framework\TestCase;

final class CombatSimulatorTest extends TestCase
{
    private CombatSimulator $sim;

    protected function setUp(): void
    {
        $this->sim = new CombatSimulator(new UnitCatalog());
    }

    public function testAttackerWinsAgainstEmptyPlanet(): void
    {
        $result = $this->sim->simulate(['cs25' => 4], new Research(), [], new Research());

        self::assertSame('attacker', $result['winner']);
        self::assertSame([], $result['rounds']);
        self::assertSame(100_000, $result['cargo_capacity']);
    }

    public function testShieldsAbsorbDamageFirst(): void
    {
        // 1 corvette (1000 firepower) against a small shield generator (5000 shield): no damage gets through.
        $result = $this->sim->simulate(['corvette' => 1], new Research(), ['smallshield' => 1], new Research());

        self::assertSame('draw', $result['winner']);
        self::assertCount(6, $result['rounds']);
        self::assertSame(0, $result['rounds'][0]['attacker_hull']);
        self::assertSame(0, $result['defender']['smallshield']['lost']);
    }

    public function testDamageBelowThresholdIsNotAccumulated(): void
    {
        // 1 corvette: 1000 - 75 shield = 925 hull damage per round against a flak with 2000 structure.
        $result = $this->sim->simulate(['corvette' => 1], new Research(), ['flak' => 1], new Research());

        self::assertSame(0, $result['defender']['flak']['lost']);
        self::assertSame('draw', $result['winner']);
    }

    public function testStrongFleetDestroysDefenseAndRepairsSixtyPercent(): void
    {
        $result = $this->sim->simulate(['destroyer' => 20], new Research(), ['laser' => 10], new Research());

        self::assertSame('attacker', $result['winner']);
        self::assertSame(10, $result['defender']['laser']['lost']);
        self::assertSame(6, $result['defender']['laser']['repaired']);
        self::assertSame(0, $result['attacker']['destroyer']['lost']);
    }

    public function testResearchChangesOutcome(): void
    {
        // 2 corvettes deal 2000 - 75 = 1925 per round: just below one flak's structure.
        $without = $this->sim->simulate(['corvette' => 2], new Research(), ['flak' => 1], new Research());
        $with = $this->sim->simulate(['corvette' => 2], new Research(weapons: 1), ['flak' => 1], new Research());

        self::assertSame(0, $without['defender']['flak']['lost']);
        self::assertSame(1, $with['defender']['flak']['lost']);
        self::assertSame('attacker', $with['winner']);
    }

    public function testUnknownUnitsAreIgnored(): void
    {
        $result = $this->sim->simulate(['cs25' => 1, 'nope' => 5], new Research(), ['nope' => 3], new Research());

        self::assertSame(['cs25'], array_keys($result['attacker']));
        self::assertSame([], $result['defender']);
    }
}
