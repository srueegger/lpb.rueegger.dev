<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Spy report visibility (wiki: Spy Report).
 *
 *   probe bonus = floor(log2(probes)), effective = own tech + bonus, delta = effective - target tech
 *   buildings: delta >= 0, fleet: >= 1, defense: >= 4, research: >= 5
 */
final class SpyCalculator
{
    public const THRESHOLDS = [
        'buildings' => 0,
        'fleet' => 1,
        'defense' => 4,
        'research' => 5,
    ];

    public static function probeBonus(int $probes): int
    {
        return $probes < 1 ? 0 : (int) floor(log($probes, 2) + 1e-9);
    }

    /** Smallest number of probes so that the delta reaches the required value. */
    public static function probesNeeded(int $ownTech, int $targetTech, int $requiredDelta): int
    {
        $bonus = max(0, $requiredDelta + $targetTech - $ownTech);
        return 2 ** $bonus;
    }

    /** @return array<string, int> section => probes needed */
    public static function probesPerSection(int $ownTech, int $targetTech): array
    {
        $result = [];
        foreach (self::THRESHOLDS as $section => $delta) {
            $result[$section] = self::probesNeeded($ownTech, $targetTech, $delta);
        }
        return $result;
    }

    /** @return list<string> sections visible with the given number of probes */
    public static function visibleSections(int $ownTech, int $targetTech, int $probes): array
    {
        $delta = $ownTech + self::probeBonus($probes) - $targetTech;
        $visible = ['resources'];
        foreach (self::THRESHOLDS as $section => $required) {
            if ($delta >= $required) {
                $visible[] = $section;
            }
        }
        return $visible;
    }
}
