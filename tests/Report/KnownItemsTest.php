<?php

declare(strict_types=1);

namespace Tests\Report;

use App\Game\Research;
use App\Game\UnitCatalog;
use App\Report\KnownItems;
use App\Report\Section;
use PHPUnit\Framework\TestCase;

final class KnownItemsTest extends TestCase
{
    public function testEveryCatalogUnitIsKnownToTheParser(): void
    {
        $catalog = new UnitCatalog();

        foreach ($catalog->ships() as $ship) {
            self::assertTrue(KnownItems::isKnown(Section::Fleet, $ship->name), $ship->name);
        }
        foreach ($catalog->defenses() as $defense) {
            self::assertTrue(KnownItems::isKnown(Section::Defense, $defense->name), $defense->name);
        }
    }

    public function testEveryTrackedResearchIsKnownToTheParser(): void
    {
        foreach (Research::FIELDS as $name) {
            self::assertTrue(KnownItems::isKnown(Section::Research, $name), $name);
        }
    }

    public function testTechTreeBuildingsAndResearch(): void
    {
        foreach (['Universität', 'Androidenfabrik', 'Recyclinganlage', 'Windkraftwerk', 'Industriekomplex'] as $name) {
            self::assertTrue(KnownItems::isKnown(Section::Buildings, $name), $name);
        }
        foreach (['Meteoritenforschung', 'Reliktanalyse', 'Hyperraumtechnik', 'Plasmatechnik', 'Wurmlochsensor', 'Terraforming'] as $name) {
            self::assertTrue(KnownItems::isKnown(Section::Research, $name), $name);
        }
        self::assertFalse(KnownItems::isKnown(Section::Fleet, 'Kolonieschiff'));
    }
}
