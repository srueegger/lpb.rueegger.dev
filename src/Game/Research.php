<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Research levels that influence combat, espionage and speed.
 */
final class Research
{
    public const FIELDS = [
        'weapons' => 'Waffensysteme',
        'shields' => 'Schildsysteme',
        'armor' => 'Materialforschung',
        'espionage' => 'Spionagetechnik',
        'drive' => 'Triebwerktechnik',
        'impulse' => 'Impulstriebwerk',
        'hyperspace' => 'Hyperraumantrieb',
        'astronomy' => 'Astronomie',
    ];

    /** Names used in spy reports (German) and the wiki (English). */
    private const REPORT_NAMES = [
        'weapons' => ['Waffensysteme', 'Weapon Systems'],
        'shields' => ['Schildsysteme', 'Shield Systems'],
        'armor' => ['Materialforschung', 'Materials Research'],
        'espionage' => ['Spionagetechnik', 'Espionage Technology'],
        'drive' => ['Triebwerktechnik', 'Drive Technology'],
        'impulse' => ['Impulstriebwerk', 'Impulse Drive'],
        'hyperspace' => ['Hyperraumantrieb', 'Hyperraumtriebwerk', 'Hyperspace Drive'],
        'astronomy' => ['Astronomie', 'Astronomy'],
    ];

    public const MAX_LEVEL = 30;

    public function __construct(
        public readonly int $weapons = 0,
        public readonly int $shields = 0,
        public readonly int $armor = 0,
        public readonly int $espionage = 0,
        public readonly int $drive = 0,
        public readonly int $impulse = 0,
        public readonly int $hyperspace = 0,
        public readonly int $astronomy = 0,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $value = static fn (string $key): int => max(0, min(self::MAX_LEVEL, (int) ($row[$key] ?? 0)));
        return new self(
            $value('weapons'), $value('shields'), $value('armor'), $value('espionage'),
            $value('drive'), $value('impulse'), $value('hyperspace'), $value('astronomy'),
        );
    }

    /**
     * Builds research from the research section of a spy report.
     *
     * @param array<string, int> $levels item name => level
     */
    public static function fromReportLevels(array $levels): self
    {
        $row = [];
        foreach (self::REPORT_NAMES as $key => $names) {
            foreach ($names as $name) {
                if (isset($levels[$name])) {
                    $row[$key] = $levels[$name];
                    break;
                }
            }
        }
        return self::fromArray($row);
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return [
            'weapons' => $this->weapons, 'shields' => $this->shields, 'armor' => $this->armor,
            'espionage' => $this->espionage, 'drive' => $this->drive, 'impulse' => $this->impulse,
            'hyperspace' => $this->hyperspace, 'astronomy' => $this->astronomy,
        ];
    }

    public function weaponFactor(): float
    {
        return 1 + 0.1 * $this->weapons;
    }

    public function shieldFactor(): float
    {
        return 1 + 0.1 * $this->shields;
    }

    public function structureFactor(): float
    {
        return 1 + 0.1 * $this->armor;
    }

    /** Each drive level adds 10 % of the base speed of the ships using that drive. */
    public function speedFactor(?string $drive): float
    {
        $level = match ($drive) {
            'drive' => $this->drive,
            'impulse' => $this->impulse,
            'hyperspace' => $this->hyperspace,
            default => 0,
        };
        return 1 + 0.1 * $level;
    }
}
