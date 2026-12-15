<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Suggests where to build the next planets so that the own sight range covers as much of the
 * galaxy map as possible.
 *
 * Source: Void Pioneers wiki. Astronomy: viewing radius = 7.5 + level × (55.5 − 7.5) / 19.
 * Planets: warriors can have 9 planets, traders 13 (start planet included).
 * The radius is measured in systems around each own planet; the distance between two systems
 * is the straight line between their coordinates (as the game shows it in parsec).
 */
final class PlanetPlanner
{
    public const MAX_PLANETS = ['warrior' => 9, 'trader' => 13];

    /** A system with known free positions is preferred if it gives at least this share of the best gain. */
    private const FREE_PREFERENCE = 0.9;

    public function __construct(
        private readonly int $min = 1,
        private readonly int $max = 99,
    ) {
    }

    public static function radius(int $astronomy): float
    {
        return 7.5 + max(0, $astronomy) * (55.5 - 7.5) / 19;
    }

    public static function maxPlanets(?string $branch): ?int
    {
        return self::MAX_PLANETS[$branch] ?? null;
    }

    /**
     * @param list<array{0: int, 1: int}> $own systems with an own planet (x, y), duplicates allowed
     * @param array<string, int> $free known free positions per system ("x:y" => count)
     * @return array{total: int, covered: int, suggestions: list<array{x: int, y: int, gain: int, covered: int, free: ?int}>}
     */
    public function plan(float $radius, array $own, int $slots, array $free = []): array
    {
        $size = $this->max - $this->min + 1;
        $total = $size * $size;
        $covered = array_fill(0, $total, false);
        $count = 0;
        foreach ($own as [$x, $y]) {
            $count += $this->cover($covered, $x, $y, $radius);
        }
        $before = $count;

        $suggestions = [];
        for ($i = 0; $i < $slots && $count < $total; $i++) {
            $pick = $this->best($covered, $radius, $free);
            if ($pick === null) {
                break;
            }
            [$x, $y, $gain] = $pick;
            $count += $this->cover($covered, $x, $y, $radius);
            $key = $x . ':' . $y;
            $suggestions[] = ['x' => $x, 'y' => $y, 'gain' => $gain, 'covered' => $count, 'free' => $free[$key] ?? null];
        }

        return ['total' => $total, 'covered' => $before, 'suggestions' => $suggestions];
    }

    /**
     * Marks the systems within the radius of (x, y) as covered.
     *
     * @param list<bool> $covered
     * @return int number of systems that were not covered before
     */
    private function cover(array &$covered, int $x, int $y, float $radius): int
    {
        $size = $this->max - $this->min + 1;
        $added = 0;
        foreach ($this->rowSpans($x, $y, $radius) as [$row, $x1, $x2]) {
            $base = ($row - $this->min) * $size - $this->min;
            for ($cx = $x1; $cx <= $x2; $cx++) {
                if (!$covered[$base + $cx]) {
                    $covered[$base + $cx] = true;
                    $added++;
                }
            }
        }
        return $added;
    }

    /**
     * The system with the largest number of newly covered systems. A system with known free
     * positions wins if it comes close to the best one, because a colony ship needs a free planet.
     *
     * @param list<bool> $covered
     * @param array<string, int> $free
     * @return array{0: int, 1: int, 2: int}|null x, y, gain
     */
    private function best(array $covered, float $radius, array $free): ?array
    {
        $size = $this->max - $this->min + 1;
        // Prefix sums of uncovered systems per row: $prefix[$r][$i] = uncovered among the first $i columns.
        $prefix = [];
        for ($r = 0; $r < $size; $r++) {
            $sum = 0;
            $line = [0];
            for ($c = 0; $c < $size; $c++) {
                $sum += $covered[$r * $size + $c] ? 0 : 1;
                $line[] = $sum;
            }
            $prefix[] = $line;
        }

        $best = null;
        $bestFree = null;
        for ($y = $this->min; $y <= $this->max; $y++) {
            for ($x = $this->min; $x <= $this->max; $x++) {
                $gain = 0;
                foreach ($this->rowSpans($x, $y, $radius) as [$row, $x1, $x2]) {
                    $line = $prefix[$row - $this->min];
                    $gain += $line[$x2 - $this->min + 1] - $line[$x1 - $this->min];
                }
                if ($gain === 0) {
                    continue;
                }
                if ($best === null || $gain > $best[2]) {
                    $best = [$x, $y, $gain];
                }
                if (($free[$x . ':' . $y] ?? 0) > 0 && ($bestFree === null || $gain > $bestFree[2])) {
                    $bestFree = [$x, $y, $gain];
                }
            }
        }
        if ($best !== null && $bestFree !== null && $bestFree[2] >= $best[2] * self::FREE_PREFERENCE) {
            return $bestFree;
        }
        return $best;
    }

    /**
     * Rows of the circle around (x, y), clipped to the map.
     *
     * @return list<array{0: int, 1: int, 2: int}> row, first and last column
     */
    private function rowSpans(int $x, int $y, float $radius): array
    {
        $spans = [];
        $reach = (int) floor($radius);
        for ($dy = -$reach; $dy <= $reach; $dy++) {
            $row = $y + $dy;
            if ($row < $this->min || $row > $this->max) {
                continue;
            }
            $half = (int) floor(sqrt($radius * $radius - $dy * $dy));
            $x1 = max($this->min, $x - $half);
            $x2 = min($this->max, $x + $half);
            if ($x1 <= $x2) {
                $spans[] = [$row, $x1, $x2];
            }
        }
        return $spans;
    }
}
