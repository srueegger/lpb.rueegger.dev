<?php

declare(strict_types=1);

namespace App\Report;

enum Section: string
{
    case Resources = 'resources';
    case Buildings = 'buildings';
    case Fleet = 'fleet';
    case Defense = 'defense';
    case Research = 'research';
    case Activity = 'activity';
    /** Unrecognised lines outside of any known section. */
    case Other = 'other';

    /** Heading as it appears in the copied report. */
    public function heading(): string
    {
        return match ($this) {
            self::Resources => 'Ressourcen / Energie',
            self::Buildings => 'Gebäude',
            self::Fleet => 'Flotte',
            self::Defense => 'Verteidigung',
            self::Research => 'Forschung',
            self::Activity => 'Flottenaktivität',
            self::Other => 'Sonstiges',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Resources => 'Ressourcen',
            default => $this->heading(),
        };
    }

    /** @return list<self> Sections that appear as headings in a report, in report order. */
    public static function reportSections(): array
    {
        return [self::Resources, self::Buildings, self::Fleet, self::Defense, self::Research, self::Activity];
    }

    public static function fromHeading(string $line): ?self
    {
        foreach (self::reportSections() as $section) {
            if ($section->heading() === $line) {
                return $section;
            }
        }
        return null;
    }

    /** Values of this section are free text (snapshot), not numbers. */
    public function isTextual(): bool
    {
        return $this === self::Activity;
    }
}
