<?php

declare(strict_types=1);

namespace App\Report;

/**
 * Item names from the in-game tech tree. Anything else is still stored, but flagged
 * in the preview so members notice new buildings, ships or typos.
 */
final class KnownItems
{
    private const ITEMS = [
        'resources' => ['Metall', 'Kristall', 'Tritium', 'Energie'],
        'buildings' => [
            'Metallmine', 'Kristallmine', 'Tritiumsynthesizer',
            'Solaranlage', 'Geo-Kraftwerk', 'Windkraftwerk',
            'Raumschiffwerft', 'Forschungslabor', 'Universität',
            'Produktionsanlage', 'Androidenfabrik', 'Industriekomplex',
            'Handelsposten', 'Recyclinganlage',
        ],
        'fleet' => [
            'Frachtschiff CS-5', 'Frachtschiff CS-25', 'Frachtschiff CS-250',
            'Korvette', 'Fregatte', 'Zerstörer', 'Schlachtschiff', 'Imperialkreuzer', 'Mutterschiff',
            'Spionagesonde', 'Terrordrohne', 'Langstreckensonde', 'Solarsatellit',
            'Recycler', 'Megarecycler', 'Siedlungsschiff', 'Voyager',
        ],
        'defense' => [
            'Flak', 'Gattlinggeschütz', 'Lasergeschütz', 'Laserphalanx', 'Ionengeschütz', 'EMP',
            'Teslaspule', 'Teslakugelwerfer', 'Kleiner Schildgenerator', 'Großer Schildgenerator',
            'Grosser Schildgenerator',
        ],
        'research' => [
            'Spionagetechnik', 'Astronomie', 'Navigationstechnik', 'Meteoritenforschung', 'Reliktanalyse',
            'Statik', 'Robotik', 'Ökologie', 'Geologie',
            'Waffensysteme', 'Schildsysteme', 'Materialforschung',
            'Triebwerktechnik', 'Impulstriebwerk', 'Hyperraumantrieb', 'Hyperraumtechnik',
            'Energiesysteme', 'Lasertechnik', 'Ionentechnik', 'Plasmatechnik',
            'Terraforming', 'Wurmlochsensor',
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
