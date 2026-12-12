<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Base values of a ship or defense unit (source: Void Pioneers wiki).
 */
final class Unit
{
    /**
     * @param list<string> $aliases other names (game languages) that refer to this unit
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly bool $isShip,
        public readonly int $firepower,
        public readonly int $shield,
        public readonly int $structure,
        public readonly int $speed = 0,
        public readonly int $capacity = 0,
        public readonly float $consumption = 0.0,
        public readonly ?string $drive = null,
        public readonly array $aliases = [],
    ) {
    }
}
