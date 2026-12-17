<?php

declare(strict_types=1);

namespace Tests\Report;

use App\Report\ParseException;
use App\Report\SlotKind;
use App\Report\SpyReportParser;
use App\Report\SystemViewParser;
use PHPUnit\Framework\TestCase;

final class SystemViewParserTest extends TestCase
{
    private SystemViewParser $parser;

    protected function setUp(): void
    {
        $this->parser = new SystemViewParser();
    }

    private static function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__ . '/../fixtures/' . $name . '.txt');
    }

    public function testDetectsSystemViewButNotSpyReport(): void
    {
        self::assertTrue(SystemViewParser::looksLikeSystem(self::fixture('system_35_45')));
        self::assertFalse(SystemViewParser::looksLikeSystem(self::fixture('report_full')));
        self::assertFalse(SystemViewParser::looksLikeSystem(self::fixture('report_fullpage')));
    }

    public function testParsesSystemCoordinatesGalaxyAndServerTime(): void
    {
        $system = $this->parser->parse(self::fixture('system_35_45'));

        self::assertSame(1, $system->galaxy);
        self::assertSame([35, 45], [$system->sysX, $system->sysY]);
        self::assertTrue($system->observedAtFromText);
        self::assertSame(SpyReportParser::TIMEZONE, $system->observedAt->getTimezone()->getName());
        self::assertSame('2026-12-13 12:12:04', $system->observedAt->format('Y-m-d H:i:s'));
        self::assertCount(16, $system->slots);
        self::assertSame([], $system->warnings);
    }

    public function testPlayerWithAllianceFreeAndEmptyPositions(): void
    {
        $system = $this->parser->parse(self::fixture('system_35_45'));

        $amatak = $system->slot(6);
        self::assertSame(SlotKind::Player, $amatak?->kind);
        self::assertSame('KT', $amatak->allianceTag);
        self::assertSame('Erde', $amatak->planetName);
        self::assertSame('Amatak', $amatak->playerName);
        self::assertNull($amatak->playerStatus);

        self::assertSame(SlotKind::Free, $system->slot(2)?->kind);
        self::assertSame(SlotKind::Free, $system->slot(11)?->kind);
        self::assertSame(SlotKind::Empty, $system->slot(1)?->kind);
        self::assertSame(SlotKind::Empty, $system->slot(16)?->kind);
        self::assertCount(13, $system->ofKind(SlotKind::Empty));
    }

    public function testEmbassyIsHubNotPlayer(): void
    {
        $text = self::fixture('system_26_57');
        $pos = strpos($text, "Marauder");
        $text = substr_replace($text, 'Embassy', $pos, strlen('Marauder'));
        $system = $this->parser->parse($text);

        $hub = $system->slot(2);
        self::assertSame(SlotKind::Hub, $hub?->kind);
        self::assertSame('Embassy', $hub->playerName);
        self::assertCount(0, array_filter($system->ofKind(SlotKind::Player), static fn ($s): bool => $s->playerName === 'Embassy'));
    }

    public function testMarauderIsNpcAndPlayerWithoutAlliance(): void
    {
        $system = $this->parser->parse(self::fixture('system_26_57'));

        $npc = $system->slot(2);
        self::assertSame(SlotKind::Npc, $npc?->kind);
        self::assertSame('Marauder', $npc->playerName);
        self::assertSame('Outpost', $npc->planetName);
        self::assertNull($npc->allianceTag);

        $znot = $system->slot(16);
        self::assertSame(SlotKind::Player, $znot?->kind);
        self::assertSame('-GOT-', $znot->allianceTag);
        self::assertSame('Tengen', $znot->planetName);
        self::assertSame('znot', $znot->playerName);
    }

    public function testDebrisFieldIsFlagged(): void
    {
        $system = $this->parser->parse(self::fixture('system_26_57'));

        self::assertSame(SlotKind::Free, $system->slot(4)?->kind);
        self::assertTrue($system->slot(4)->debris);
        self::assertFalse($system->slot(8)?->debris);
    }

    public function testAnomalyHeldByAlliance(): void
    {
        $system = $this->parser->parse(self::fixture('system_66_29'));

        $anomaly = $system->slot(6);
        self::assertSame(SlotKind::Anomaly, $anomaly?->kind);
        self::assertSame('LPB', $anomaly->allianceTag);
        self::assertNull($anomaly->playerName);
        self::assertCount(15, $system->ofKind(SlotKind::Empty));
    }

    public function testStatusSuffixIsSplitFromName(): void
    {
        $system = $this->parser->parse(self::fixture('system_21_50'));

        $borg = $system->slot(9);
        self::assertSame(SlotKind::Player, $borg?->kind);
        self::assertSame('Borg', $borg->playerName);
        self::assertSame('u', $borg->statusCode);
        self::assertSame('vacation', $borg->playerStatus);
        self::assertSame('Unimatrix02', $borg->planetName);
        self::assertSame('LPB', $borg->allianceTag);
        self::assertSame(SlotKind::Npc, $system->slot(13)?->kind);
        self::assertSame(SlotKind::Free, $system->slot(1)?->kind);
        self::assertSame(SlotKind::Free, $system->slot(15)?->kind);
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function statusCodes(): iterable
    {
        yield 'inaktiv' => ['i', 'inactive'];
        yield 'lange inaktiv' => ['I', 'inactive'];
        yield 'Urlaub' => ['u', 'vacation'];
        yield 'Neuling' => ['n', 'newbie'];
        yield 'unbekannt' => ['x', null];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('statusCodes')]
    public function testStatusCodes(string $code, ?string $expected): void
    {
        $text = str_replace('Amatak', "Amatak ({$code})", self::fixture('system_35_45'));
        $slot = $this->parser->parse($text)->slot(6);

        self::assertSame('Amatak', $slot?->playerName);
        self::assertSame($expected, $slot->playerStatus);
    }

    public function testFlightListAfterTableIsIgnored(): void
    {
        $system = $this->parser->parse(self::fixture('system_35_45'));

        foreach ($system->slots as $slot) {
            self::assertNotSame('Testpilot', $slot->playerName);
        }
    }

    public function testMissingServerTimeFallsBackToNow(): void
    {
        $text = (string) preg_replace('/^Serverzeit: .*$/m', '', self::fixture('system_35_45'));
        $now = new \DateTimeImmutable('2026-12-14 08:00:00', new \DateTimeZone('UTC'));

        $system = $this->parser->parse($text, $now);

        self::assertFalse($system->observedAtFromText);
        self::assertSame('2026-12-14 09:00:00', $system->observedAt->format('Y-m-d H:i:s'));
    }

    public function testWindowsLineEndingsAndEmojiVariant(): void
    {
        $text = str_replace(["\n", '🔎'], ["\r\n", "🔎\u{FE0F}"], self::fixture('system_21_50'));
        $system = $this->parser->parse($text);

        self::assertSame('Borg', $system->slot(9)?->playerName);
        self::assertSame([], $system->warnings);
    }

    public function testMissingSystemLineGivesError(): void
    {
        $text = (string) preg_replace('/^System \d+:\d+ öffnen$/m', '', self::fixture('system_35_45'));

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('System X:Y öffnen');
        $this->parser->parse($text);
    }

    public function testIncompleteTableGivesError(): void
    {
        $text = (string) preg_replace('/^1[0-6]\n/m', '', self::fixture('system_35_45'));

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('von 16 Positionen');
        $this->parser->parse($text);
    }

    public function testTwoSystemsAreRejected(): void
    {
        $text = self::fixture('system_35_45') . "\n" . self::fixture('system_26_57');

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('mehrere');
        $this->parser->parse($text);
    }

    public function testRelicScanIconOfRelicResearchIsIgnored(): void
    {
        $system = $this->parser->parse(self::fixture('system_66_44'));

        self::assertSame([66, 44], [$system->sysX, $system->sysY]);
        self::assertSame([3, 4, 6, 8, 13, 16], array_map(
            static fn ($slot): int => $slot->position,
            $system->ofKind(SlotKind::Free)
        ));
        self::assertSame([], $system->ofKind(SlotKind::Anomaly));
        $artos = $system->slot(2);
        self::assertSame(SlotKind::Player, $artos?->kind);
        self::assertSame('Melpomène', $artos->planetName);
        self::assertSame('Artos', $artos->playerName);
        self::assertCount(1, $system->ofKind(SlotKind::Player));
        self::assertSame([], $system->warnings);
    }

    /** Firefox does not copy the coordinate input fields; the «System X:Y öffnen» line is enough. */
    public function testPasteWithoutCoordinateFieldsUsesSystemLine(): void
    {
        $text = str_replace("(Radius: 25.18)\n35\n45\n", "(Radius: 25.18)\n", self::fixture('system_35_45'));
        self::assertTrue(SystemViewParser::looksLikeSystem($text));
        $system = $this->parser->parse($text);
        self::assertSame([35, 45], [$system->sysX, $system->sysY]);
    }

    public function testPasteWithoutSystemLineIsRefused(): void
    {
        $text = (string) preg_replace('/^System 35:45 öffnen$/mu', '', self::fixture('system_35_45'));
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('Koordinaten des Systems fehlen');
        $this->parser->parse($text);
    }

    public function testCoordinateFieldsMustMatchSystemLine(): void
    {
        $text = str_replace("(Radius: 25.18)\n35\n45\n", "(Radius: 25.18)\n35\n46\n", self::fixture('system_35_45'));
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('passen nicht zusammen');
        $this->parser->parse($text);
    }

    /** Planets named like a row number ("2", "4") must not shift the rows. */
    public function testPlanetNamedLikeRowNumber(): void
    {
        $system = $this->parser->parse(self::fixture('system_43_53'));

        self::assertSame([1, 4, 10, 12], array_map(
            static fn ($slot): int => $slot->position,
            $system->ofKind(SlotKind::Player)
        ));
        self::assertSame('2', $system->slot(1)?->planetName);
        self::assertSame('merre', $system->slot(1)->playerName);
        self::assertSame('vacation', $system->slot(1)->playerStatus);
        self::assertSame(SlotKind::Empty, $system->slot(2)?->kind);
        self::assertSame(SlotKind::Free, $system->slot(3)?->kind);
        self::assertSame('4', $system->slot(4)?->planetName);
        self::assertSame('merre', $system->slot(4)->playerName);
        self::assertSame('Colony', $system->slot(12)?->planetName);
        self::assertSame([], $system->warnings);
    }

    public function testPlanetNamedLikeNextRowNumberWithoutSpyIcon(): void
    {
        $text = str_replace("merre (u)\n🔎\n2\n3\n", "merre (u)\n2\n3\n", self::fixture('system_43_53'));
        $system = $this->parser->parse($text);
        self::assertSame('2', $system->slot(1)?->planetName);
        self::assertSame(SlotKind::Empty, $system->slot(2)?->kind);
    }

    public function testRelicScanIconNextToDebrisAndPlayer(): void
    {
        $text = str_replace("3\nUnbewohnt\n🔭\n", "3\n#\nUnbewohnt\n🔭\n", self::fixture('system_66_44'));
        $text = str_replace("Artos\n🔎\n", "Artos (i)\n🔎\n🔭\n", $text);
        $system = $this->parser->parse($text);

        self::assertSame(SlotKind::Free, $system->slot(3)?->kind);
        self::assertTrue($system->slot(3)->debris);
        self::assertSame('Artos', $system->slot(2)?->playerName);
        self::assertSame('inactive', $system->slot(2)->playerStatus);
        self::assertSame([], $system->warnings);
    }

    /** "(s)" means "much weaker than the one looking" and differs per member. */
    public function testWeakMarkerIsNotKept(): void
    {
        $text = str_replace('Amatak', 'Amatak (s)', self::fixture('system_35_45'));
        $slot = $this->parser->parse($text)->slot(6);
        self::assertSame('Amatak', $slot?->playerName);
        self::assertNull($slot->statusCode);
        self::assertNull($slot->playerStatus);

        $text = str_replace('Amatak', 'Amatak (i s)', self::fixture('system_35_45'));
        $slot = $this->parser->parse($text)->slot(6);
        self::assertSame('i', $slot?->statusCode);
        self::assertSame('inactive', $slot->playerStatus);
    }

    /** In a narrow window the game shows "G1" instead of "Galaxie 1". */
    public function testShortGalaxyLabel(): void
    {
        $text = str_replace("Galaxie 1\n", "G2\n", self::fixture('system_35_45'));
        self::assertSame(2, $this->parser->parse($text)->galaxy);
    }
}
