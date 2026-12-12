<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Deterministic estimate of a battle, following the rules described in the wiki (Combat System):
 *
 * - up to 6 rounds, both sides fire at the same time with their total firepower
 * - the opponent's shield points absorb damage first, shields are full again each round
 * - remaining hull damage is spread over unit types in proportion to their structure pool
 * - a type only loses units if its share reaches a full unit's structure in that round
 * - 60 % of destroyed defenses (rounded down) are repaired after the battle
 *
 * The game adds a random factor, so the result is an estimate.
 */
final class CombatSimulator
{
    public const MAX_ROUNDS = 6;
    public const DEFENSE_REPAIR = 0.6;

    public function __construct(private readonly UnitCatalog $catalog)
    {
    }

    /**
     * @param array<string, int> $attacker unit key => count
     * @param array<string, int> $defender unit key => count (ships and defenses)
     * @return array{
     *     winner: 'attacker'|'defender'|'draw',
     *     rounds: list<array{attacker_damage: int, defender_damage: int, attacker_hull: int, defender_hull: int,
     *         attacker_left: int, defender_left: int}>,
     *     attacker: array<string, array{start: int, end: int, lost: int}>,
     *     defender: array<string, array{start: int, end: int, lost: int, repaired: int}>,
     *     cargo_capacity: int
     * }
     */
    public function simulate(array $attacker, Research $attackerResearch, array $defender, Research $defenderResearch): array
    {
        $a = $this->side($attacker, $attackerResearch);
        $d = $this->side($defender, $defenderResearch);
        $startA = array_map(static fn (array $u): int => $u['count'], $a);
        $startD = array_map(static fn (array $u): int => $u['count'], $d);

        $rounds = [];
        for ($round = 1; $round <= self::MAX_ROUNDS; $round++) {
            if (self::alive($a) === 0 || self::alive($d) === 0) {
                break;
            }
            $damageA = self::firepower($a);
            $damageD = self::firepower($d);
            $hullToD = max(0, $damageA - self::shieldPool($d));
            $hullToA = max(0, $damageD - self::shieldPool($a));
            $d = self::applyHullDamage($d, $hullToD);
            $a = self::applyHullDamage($a, $hullToA);
            $rounds[] = [
                'attacker_damage' => (int) round($damageA),
                'defender_damage' => (int) round($damageD),
                'attacker_hull' => (int) round($hullToD),
                'defender_hull' => (int) round($hullToA),
                'attacker_left' => self::alive($a),
                'defender_left' => self::alive($d),
            ];
        }

        $aliveA = self::alive($a);
        $aliveD = self::alive($d);
        $winner = match (true) {
            $aliveA > 0 && $aliveD === 0 => 'attacker',
            $aliveD > 0 && $aliveA === 0 => 'defender',
            default => 'draw',
        };

        $attackerResult = [];
        $cargo = 0;
        foreach ($a as $key => $u) {
            $attackerResult[$key] = ['start' => $startA[$key], 'end' => $u['count'], 'lost' => $startA[$key] - $u['count']];
            $cargo += $u['count'] * $u['unit']->capacity;
        }
        $defenderResult = [];
        foreach ($d as $key => $u) {
            $lost = $startD[$key] - $u['count'];
            $repaired = $u['unit']->isShip ? 0 : (int) floor($lost * self::DEFENSE_REPAIR);
            $defenderResult[$key] = ['start' => $startD[$key], 'end' => $u['count'], 'lost' => $lost, 'repaired' => $repaired];
        }

        return [
            'winner' => $winner,
            'rounds' => $rounds,
            'attacker' => $attackerResult,
            'defender' => $defenderResult,
            'cargo_capacity' => $cargo,
        ];
    }

    /**
     * @param array<string, int> $counts
     * @return array<string, array{unit: Unit, count: int, fire: float, shield: float, structure: float}>
     */
    private function side(array $counts, Research $research): array
    {
        $side = [];
        foreach ($counts as $key => $count) {
            $unit = $this->catalog->get($key);
            if ($unit === null || $count <= 0) {
                continue;
            }
            $side[$key] = [
                'unit' => $unit,
                'count' => $count,
                'fire' => $unit->firepower * $research->weaponFactor(),
                'shield' => $unit->shield * $research->shieldFactor(),
                'structure' => $unit->structure * $research->structureFactor(),
            ];
        }
        return $side;
    }

    /** @param array<string, array{count: int}> $side */
    private static function alive(array $side): int
    {
        return array_sum(array_map(static fn (array $u): int => $u['count'], $side));
    }

    /** @param array<string, array{count: int, fire: float}> $side */
    private static function firepower(array $side): float
    {
        return array_sum(array_map(static fn (array $u): float => $u['count'] * $u['fire'], $side));
    }

    /** @param array<string, array{count: int, shield: float}> $side */
    private static function shieldPool(array $side): float
    {
        return array_sum(array_map(static fn (array $u): float => $u['count'] * $u['shield'], $side));
    }

    /**
     * @param array<string, array{unit: Unit, count: int, fire: float, shield: float, structure: float}> $side
     * @return array<string, array{unit: Unit, count: int, fire: float, shield: float, structure: float}>
     */
    private static function applyHullDamage(array $side, float $hullDamage): array
    {
        $pool = array_sum(array_map(static fn (array $u): float => $u['count'] * $u['structure'], $side));
        if ($hullDamage <= 0 || $pool <= 0) {
            return $side;
        }
        foreach ($side as $key => $u) {
            if ($u['count'] === 0 || $u['structure'] <= 0) {
                continue;
            }
            $share = $hullDamage * ($u['count'] * $u['structure']) / $pool;
            $destroyed = min($u['count'], (int) floor($share / $u['structure'] + 1e-9));
            $side[$key]['count'] = $u['count'] - $destroyed;
        }
        return $side;
    }
}
