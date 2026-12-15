<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testGameSystemUrlPadsCoordinates(): void
    {
        unset($_ENV['GAME_SYSTEM_URL']);

        self::assertSame('https://g1.void-pioneers.de/sonnensystem/?pos=43:53', game_system_url(1, 43, 53));
        self::assertSame('https://g1.void-pioneers.de/sonnensystem/?pos=06:89', game_system_url(1, 6, 89));
        self::assertSame('https://g666.void-pioneers.de/sonnensystem/?pos=70:04', game_system_url(666, 70, 4));
    }

    public function testGameSystemLinkIsEscapedAndOpensNewTab(): void
    {
        $_ENV['GAME_SYSTEM_URL'] = 'https://example.test/?a=1&pos={x}:{y}';

        $html = game_system_link(1, 1, 2);

        self::assertStringContainsString('href="https://example.test/?a=1&amp;pos=01:02"', $html);
        self::assertStringContainsString('rel="noopener noreferrer"', $html);
        unset($_ENV['GAME_SYSTEM_URL']);
    }

    public function testAnomalyCoords(): void
    {
        self::assertSame('66:29:6', anomaly_coords(['sys_x' => 66, 'sys_y' => 29, 'position' => 6]));
        self::assertSame('66:29', anomaly_coords(['sys_x' => 66, 'sys_y' => 29, 'position' => null]));
    }

    public function testLevelText(): void
    {
        self::assertSame('Stufe 21', level_text('Stufe 21', 21));
        self::assertSame('Stufe 28 / 28 / 27', level_text('Stufe 28/28/27', 28));
        self::assertSame('Stufe 5', level_text(null, 5));
    }

    public function testDefenseText(): void
    {
        self::assertSame('35%', defense_text(35));
        self::assertSame('96%, 10 von 32 Sonden abgeschossen', defense_text(96, 10, 32));
        self::assertSame('–', defense_text(null));
    }

    public function testPlayerStatusMarkers(): void
    {
        self::assertSame('i', player_status_short('inactive'));
        self::assertSame('u', player_status_short('vacation'));
        self::assertSame('n', player_status_short('newbie'));
        self::assertSame('a', player_status_short('farmed'));
        self::assertNull(player_status_short('active'));
        self::assertNull(player_status_short(null));
    }

    public function testPlayerLink(): void
    {
        $html = player_link(7, 'SpaceRanger', 'inactive');
        self::assertStringContainsString('<a href="/players/7">SpaceRanger</a>', $html);
        self::assertStringContainsString('data-tip="inaktiv">(i)</abbr>', $html);

        self::assertStringNotContainsString('abbr', player_link(7, 'Artos', 'active'));
        self::assertStringNotContainsString('<a ', player_link(null, '<b>x</b>', null));
        self::assertStringContainsString('&lt;b&gt;', player_link(null, '<b>x</b>', null));
    }

    public function testPlayerBranchIcon(): void
    {
        self::assertSame('', player_branch_icon(null));
        self::assertSame('', player_branch_icon('unknown'));
        self::assertStringContainsString('data-tip="Händler"', player_branch_icon('trader'));
        self::assertStringContainsString('data-tip="Krieger"', player_branch_icon('warrior'));
        $link = player_link(3, 'Artos', 'inactive', 'warrior');
        self::assertStringContainsString('(i)</abbr> <span class="pbranch pbranch-warrior tip"', $link);
    }
}
