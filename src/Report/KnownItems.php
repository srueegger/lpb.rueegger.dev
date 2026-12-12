<?php

declare(strict_types=1);

namespace App\Report;

/**
 * Item names seen in real reports. Anything else is still stored, but flagged
 * in the preview so members notice new buildings, ships or typos.
 */
final class KnownItems
{
    private const ITEMS = [
        'resources' => ['Metall', 'Kristall', 'Tritium', 'Energie'],
        'buildings' => [
            'Solaranlage', 'Geo-Kraftwerk', 'Metallmine', 'Kristallmine', 'Tritiumsynthesizer',
            'Raumschiffwerft', 'Produktionsanlage', 'Forschungslabor', 'Handelsposten',
        ],
        'fleet' => [
            'Frachtschiff CS-25', 'Frachtschiff CS-250', 'Korvette', 'Fregatte', 'Zerstörer',
            'Spionagesonde', 'Langstreckensonde', 'Solarsatellit',
        ],
        'defense' => ['Kleiner Schildgenerator', 'Flak', 'Gattlinggeschütz', 'Lasergeschütz', 'Ionengeschütz'],
        'research' => [
            'Ökologie', 'Waffensysteme', 'Triebwerktechnik', 'Statik', 'Spionagetechnik', 'Schildsysteme',
            'Robotik', 'Navigationstechnik', 'Materialforschung', 'Lasertechnik', 'Ionentechnik',
            'Impulstriebwerk', 'Geologie', 'Energiesysteme', 'Astronomie',
        ],
        'activity' => [
            'Eingehende Aktivität', 'Ausgehende Aktivität', 'Eingehende Logistik', 'Eingehende Kampfbewegungen',
            'Ausgehende Kampfbewegungen', 'Sonstige ausgehende Bewegungen', 'Rückkehraktivität',
        ],
    ];

    public static function isKnown(Section $section, string $name): bool
    {
        return in_array($name, self::ITEMS[$section->value] ?? [], true);
    }
}
