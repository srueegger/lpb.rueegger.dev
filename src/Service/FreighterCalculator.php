<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Config;

/**
 * Calculates how many freighters are needed to carry the loot of a target.
 */
final class FreighterCalculator
{
    /**
     * @param array<string, int> $capacities ship name => cargo capacity
     * @param int $lootPercent share of the resources that can be looted
     */
    public function __construct(
        public readonly array $capacities,
        public readonly int $lootPercent,
    ) {
    }

    /**
     * CARGO_SHIPS="Frachtschiff CS-25:25000,Frachtschiff CS-250:250000", LOOT_PERCENT=50
     */
    public static function fromConfig(Config $config): self
    {
        $capacities = [];
        foreach ($config->list('CARGO_SHIPS') as $entry) {
            $pos = strrpos($entry, ':');
            if ($pos === false) {
                continue;
            }
            $name = trim(substr($entry, 0, $pos));
            $capacity = (int) trim(substr($entry, $pos + 1));
            if ($name !== '' && $capacity > 0) {
                $capacities[$name] = $capacity;
            }
        }
        if ($capacities === []) {
            $capacities = ['Frachtschiff CS-25' => 25_000, 'Frachtschiff CS-250' => 250_000];
        }
        $percent = max(1, min(100, $config->int('LOOT_PERCENT', 50)));
        return new self($capacities, $percent);
    }

    public function loot(int $totalResources, ?int $percent = null): int
    {
        $percent ??= $this->lootPercent;
        return intdiv(max(0, $totalResources) * $percent, 100);
    }

    /**
     * @return array<string, int> ship name => number of ships needed (rounded up)
     */
    public function shipsNeeded(int $totalResources, ?int $percent = null): array
    {
        $loot = $this->loot($totalResources, $percent);
        $result = [];
        foreach ($this->capacities as $name => $capacity) {
            $result[$name] = (int) ceil($loot / $capacity);
        }
        return $result;
    }
}
