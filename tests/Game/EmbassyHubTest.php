<?php

declare(strict_types=1);

namespace Tests\Game;

use App\Game\EmbassyHub;
use PHPUnit\Framework\TestCase;

final class EmbassyHubTest extends TestCase
{
    public function testNineHubsOnAThreeByThreeGrid(): void
    {
        self::assertCount(9, EmbassyHub::HUBS);
        self::assertSame('Hub Central', EmbassyHub::at(50, 50));
        self::assertSame('Hub South East', EmbassyHub::at(83, 83));
        self::assertNull(EmbassyHub::at(50, 51));
    }

    public function testOwnerName(): void
    {
        self::assertTrue(EmbassyHub::isOwner('Embassy'));
        self::assertTrue(EmbassyHub::isOwner(' embassy '));
        self::assertFalse(EmbassyHub::isOwner('Embassador'));
        self::assertFalse(EmbassyHub::isOwner(null));
    }
}
