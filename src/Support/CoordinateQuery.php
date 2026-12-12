<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Interprets a search term as coordinates.
 *
 * Coordinates are galaxy, solar system (x:y) and position. Reports show "x:y:position"
 * without the galaxy, so three numbers are read primarily as x:y:position.
 */
final class CoordinateQuery
{
    private function __construct(
        public readonly ?int $galaxy,
        public readonly int $x,
        public readonly int $y,
        public readonly ?int $position,
    ) {
    }

    /**
     * @return list<self> possible interpretations, most likely first; empty if not coordinates
     */
    public static function parse(string $query): array
    {
        $query = trim($query, " \t()[]");
        if (preg_match('/^\d{1,4}(?:\s*[:.\/]\s*\d{1,4}){1,3}$/', $query) !== 1) {
            return [];
        }
        $parts = array_map('intval', preg_split('/\s*[:.\/]\s*/', $query) ?: []);

        return match (count($parts)) {
            2 => [new self(null, $parts[0], $parts[1], null)],
            3 => [
                new self(null, $parts[0], $parts[1], $parts[2]),
                new self($parts[0], $parts[1], $parts[2], null),
            ],
            4 => [new self($parts[0], $parts[1], $parts[2], $parts[3])],
            default => [],
        };
    }

    public function describe(): string
    {
        $system = "System {$this->x}:{$this->y}";
        $text = $this->position === null ? $system : "Planet {$this->x}:{$this->y}:{$this->position}";
        return $this->galaxy === null ? $text : "{$text} in Galaxie {$this->galaxy}";
    }
}
