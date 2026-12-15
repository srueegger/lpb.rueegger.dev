<?php

declare(strict_types=1);

namespace Tests\Game;

use App\Game\Research;
use App\Game\UnitCatalog;
use PHPUnit\Framework\TestCase;

final class UnitCatalogTest extends TestCase
{
    public function testFindsUnitsByReportNamesAndAliases(): void
    {
        $catalog = new UnitCatalog();

        self::assertSame('cs25', $catalog->findByName('Frachtschiff CS-25')?->key);
        self::assertSame('destroyer', $catalog->findByName('Zerstörer')?->key);
        self::assertSame('gatling', $catalog->findByName('Gattlinggeschütz')?->key);
        self::assertSame('smallshield', $catalog->findByName('Kleiner Schildgenerator')?->key);
        self::assertSame('cruiser', $catalog->findByName('Imperial Cruiser')?->key);
        self::assertNull($catalog->findByName('Quantenreaktor'));
    }

    public function testAllReportFixtureUnitsAreKnown(): void
    {
        $catalog = new UnitCatalog();
        $names = ['Frachtschiff CS-25', 'Korvette', 'Fregatte', 'Zerstörer', 'Spionagesonde', 'Langstreckensonde',
            'Solarsatellit', 'Kleiner Schildgenerator', 'Flak', 'Gattlinggeschütz', 'Lasergeschütz', 'Ionengeschütz'];

        foreach ($names as $name) {
            self::assertNotNull($catalog->findByName($name), $name);
        }
    }

    public function testResearchFactors(): void
    {
        $research = new Research(weapons: 6, shields: 6, armor: 5, drive: 6, impulse: 4, hyperspace: 0);

        self::assertEqualsWithDelta(1.6, $research->weaponFactor(), 1e-9);
        self::assertEqualsWithDelta(1.5, $research->structureFactor(), 1e-9);
        self::assertEqualsWithDelta(1.6, $research->speedFactor('drive'), 1e-9);
        self::assertEqualsWithDelta(1.4, $research->speedFactor('impulse'), 1e-9);
        self::assertEqualsWithDelta(1.0, $research->speedFactor(null), 1e-9);
    }

    public function testResearchFromReportLevels(): void
    {
        $research = Research::fromReportLevels(['Waffensysteme' => 6, 'Schildsysteme' => 6, 'Materialforschung' => 5,
            'Spionagetechnik' => 6, 'Triebwerktechnik' => 6, 'Impulstriebwerk' => 4, 'Robotik' => 2, 'Astronomie' => 7]);

        self::assertSame(
            ['weapons' => 6, 'shields' => 6, 'armor' => 5, 'espionage' => 6, 'drive' => 6, 'impulse' => 4, 'hyperspace' => 0, 'astronomy' => 7],
            $research->toArray()
        );
    }

    public function testAllTechTreeNamesResolve(): void
    {
        $catalog = new UnitCatalog();
        $names = [
            'Frachtschiff CS-5', 'Korvette', 'Zerstörer', 'Spionagesonde', 'Solarsatellit', 'Recycler', 'Siedlungsschiff',
            'Frachtschiff CS-25', 'Fregatte', 'Schlachtschiff', 'Mutterschiff', 'Terrordrohne', 'Megarecycler', 'Voyager',
            'Frachtschiff CS-250', 'Imperialkreuzer', 'Langstreckensonde',
            'Flak', 'Lasergeschütz', 'Ionengeschütz', 'Teslaspule', 'Kleiner Schildgenerator',
            'Gattlinggeschütz', 'Laserphalanx', 'EMP', 'Teslakugelwerfer', 'Großer Schildgenerator',
        ];

        foreach ($names as $name) {
            self::assertNotNull($catalog->findByName($name), $name);
        }
        self::assertCount(17, $catalog->ships());
        self::assertCount(10, $catalog->defenses());
        self::assertSame('Siedlungsschiff', $catalog->get('colony')?->name);
        self::assertSame('Imperialkreuzer', $catalog->get('cruiser')?->name);
    }
}
