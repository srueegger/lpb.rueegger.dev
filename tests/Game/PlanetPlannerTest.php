<?php

declare(strict_types=1);

namespace Tests\Game;

use App\Game\PlanetPlanner;
use PHPUnit\Framework\TestCase;

final class PlanetPlannerTest extends TestCase
{
    /** Values shown in the game: "Sichtweite: 7 Astronomie (Radius: 25.18)", level 8: 27.71. */
    public function testRadiusMatchesGame(): void
    {
        self::assertSame('7.50', number_format(PlanetPlanner::radius(0), 2));
        self::assertSame('25.18', number_format(PlanetPlanner::radius(7), 2));
        self::assertSame('27.71', number_format(PlanetPlanner::radius(8), 2));
        self::assertSame('55.50', number_format(PlanetPlanner::radius(19), 2));
    }

    public function testMaxPlanetsPerBranch(): void
    {
        self::assertSame(9, PlanetPlanner::maxPlanets('warrior'));
        self::assertSame(13, PlanetPlanner::maxPlanets('trader'));
        self::assertNull(PlanetPlanner::maxPlanets(null));
    }

    public function testCoverageOfOnePlanet(): void
    {
        $planner = new PlanetPlanner(1, 21);
        // Radius 1: the system itself and its four neighbours.
        $plan = $planner->plan(1.0, [[10, 10]], 0);
        self::assertSame(441, $plan['total']);
        self::assertSame(5, $plan['covered']);
        self::assertSame([], $plan['suggestions']);
    }

    public function testSuggestionsSpreadOverTheMap(): void
    {
        $planner = new PlanetPlanner(1, 40);
        $plan = $planner->plan(10.0, [[5, 5]], 3);

        self::assertCount(3, $plan['suggestions']);
        $previous = $plan['covered'];
        foreach ($plan['suggestions'] as $s) {
            self::assertGreaterThan(0, $s['gain']);
            self::assertSame($previous + $s['gain'], $s['covered']);
            // Far enough from the own planet that the circles do not mostly overlap.
            self::assertGreaterThan(10.0, hypot($s['x'] - 5, $s['y'] - 5));
            $previous = $s['covered'];
        }
    }

    public function testStopsWhenTheMapIsCovered(): void
    {
        $planner = new PlanetPlanner(1, 10);
        $plan = $planner->plan(20.0, [[5, 5]], 4);
        self::assertSame(100, $plan['covered']);
        self::assertSame([], $plan['suggestions']);
    }

    public function testPrefersSystemWithKnownFreePositions(): void
    {
        $planner = new PlanetPlanner(1, 40);
        $best = $planner->plan(10.0, [[5, 5]], 1)['suggestions'][0];
        $near = ($best['x'] + 1) . ':' . $best['y'];
        $plan = $planner->plan(10.0, [[5, 5]], 1, [$near => 2]);
        self::assertSame($near, $plan['suggestions'][0]['x'] . ':' . $plan['suggestions'][0]['y']);
        self::assertSame(2, $plan['suggestions'][0]['free']);
    }

    public function testFullGalaxyIsFastEnough(): void
    {
        $start = microtime(true);
        $plan = (new PlanetPlanner())->plan(PlanetPlanner::radius(7), [[33, 51], [21, 50]], 11);
        self::assertLessThan(3.0, microtime(true) - $start);
        self::assertSame(9801, $plan['total']);
        self::assertNotEmpty($plan['suggestions']);
    }
}
