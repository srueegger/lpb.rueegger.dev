<?php

declare(strict_types=1);

namespace App\Report;

enum SectionState: string
{
    /** The section was spied and contains values. */
    case Visible = 'visible';
    /** The section was spied and is empty ("—"), e.g. no fleet at all. */
    case Empty = 'empty';
    /** The section was not spied ("Nicht sichtbar"); nothing is known. */
    case NotVisible = 'not_visible';

    public function label(): string
    {
        return match ($this) {
            self::Visible => 'sichtbar',
            self::Empty => 'leer',
            self::NotVisible => 'nicht sichtbar',
        };
    }

    /** True if the section tells us something reliable about the target. */
    public function isKnown(): bool
    {
        return $this !== self::NotVisible;
    }
}
