<?php

declare(strict_types=1);

namespace Tests\Report;

use App\Report\ParseException;
use App\Report\ParsedReport;
use App\Report\Section;
use App\Report\SectionState;
use App\Report\SpyReportParser;
use App\Report\ValueKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpyReportParserTest extends TestCase
{
    private SpyReportParser $parser;

    protected function setUp(): void
    {
        $this->parser = new SpyReportParser();
    }

    private static function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__ . '/../fixtures/' . $name . '.txt');
    }

    private function parseFixture(string $name): ParsedReport
    {
        return $this->parser->parse(self::fixture($name));
    }

    public function testParsesHeaderOfFullReport(): void
    {
        $report = $this->parseFixture('report_full');

        self::assertSame('Artos', $report->playerName);
        self::assertNull($report->galaxy);
        self::assertSame(70, $report->sysX);
        self::assertSame(46, $report->sysY);
        self::assertSame(3, $report->position);
        self::assertSame(35, $report->defensePercent);
        self::assertSame(8, $report->spyTechOwn);
        self::assertSame(6, $report->spyTechTarget);
    }

    public function testReportTimeIsInterpretedAsZurichTime(): void
    {
        $report = $this->parseFixture('report_full');

        self::assertSame('Europe/Zurich', $report->reportedAt->getTimezone()->getName());
        self::assertSame('2026-12-12 21:59:35', $report->reportedAt->format('Y-m-d H:i:s'));
        $utc = $report->reportedAt->setTimezone(new \DateTimeZone('UTC'));
        self::assertSame('2026-12-12 20:59:35', $utc->format('Y-m-d H:i:s'));
    }

    public function testAllSectionsOfFullReportAreVisible(): void
    {
        $report = $this->parseFixture('report_full');

        foreach (Section::reportSections() as $section) {
            self::assertSame(SectionState::Visible, $report->sectionState($section), $section->value);
        }
    }

    public function testValueCountsPerSectionOfFullReport(): void
    {
        $report = $this->parseFixture('report_full');

        self::assertCount(3, $report->valuesFor(Section::Resources));
        self::assertCount(7, $report->valuesFor(Section::Buildings));
        self::assertCount(7, $report->valuesFor(Section::Fleet));
        self::assertCount(5, $report->valuesFor(Section::Defense));
        self::assertCount(15, $report->valuesFor(Section::Research));
        self::assertCount(7, $report->valuesFor(Section::Activity));
        self::assertSame([], $report->valuesFor(Section::Other));
    }

    public function testParsesNumbersWithThousandSeparators(): void
    {
        $report = $this->parseFixture('report_full');

        $metal = $report->value(Section::Resources, 'Metall');
        self::assertNotNull($metal);
        self::assertSame(43153, $metal->number);
        self::assertSame(ValueKind::Amount, $metal->kind);
        self::assertSame(20130, $report->value(Section::Resources, 'Kristall')?->number);
        self::assertSame(31922, $report->value(Section::Resources, 'Tritium')?->number);
    }

    public function testParsesLevels(): void
    {
        $report = $this->parseFixture('report_full');

        $mine = $report->value(Section::Buildings, 'Metallmine');
        self::assertNotNull($mine);
        self::assertSame(21, $mine->number);
        self::assertSame(ValueKind::Level, $mine->kind);
        self::assertSame('Stufe 21', $mine->raw);
    }

    public function testParsesFleetAndDefenseCounts(): void
    {
        $report = $this->parseFixture('report_full');

        self::assertSame(5, $report->value(Section::Fleet, 'Frachtschiff CS-25')?->number);
        self::assertSame(14, $report->value(Section::Fleet, 'Zerstörer')?->number);
        self::assertSame(63, $report->value(Section::Fleet, 'Solarsatellit')?->number);
        self::assertSame(50, $report->value(Section::Defense, 'Gattlinggeschütz')?->number);
        self::assertSame(3, $report->value(Section::Defense, 'Kleiner Schildgenerator')?->number);
    }

    public function testResearchSpyTechIsNotConfusedWithHeaderLine(): void
    {
        $report = $this->parseFixture('report_full');

        $spy = $report->value(Section::Research, 'Spionagetechnik');
        self::assertNotNull($spy);
        self::assertSame(6, $spy->number);
        self::assertSame(8, $report->spyTechOwn);
    }

    public function testParsesFleetActivityAsText(): void
    {
        $report = $this->parseFixture('report_full');

        $incoming = $report->value(Section::Activity, 'Eingehende Aktivität');
        self::assertNotNull($incoming);
        self::assertSame('erkannt', $incoming->raw);
        self::assertSame(ValueKind::Text, $incoming->kind);
        self::assertNull($incoming->number);
        self::assertSame('eine Bewegungen', $report->value(Section::Activity, 'Eingehende Kampfbewegungen')?->raw);
        self::assertSame('nicht erkannt', $report->value(Section::Activity, 'Rückkehraktivität')?->raw);
    }

    public function testFullReportHasNoUnknownValuesOrWarnings(): void
    {
        $report = $this->parseFixture('report_full');

        self::assertSame([], $report->unknownValues());
        self::assertSame([], $report->warnings);
    }

    public function testIgnoredLinesAreNotStored(): void
    {
        $report = $this->parseFixture('report_full');

        foreach ($report->values as $value) {
            self::assertStringNotContainsString('Systemnachricht', $value->key);
            self::assertStringNotContainsString('Adressbuch', $value->key);
            self::assertStringNotContainsString('Aktivitätsdaten', $value->key);
            self::assertNotSame('Eigene Aktion', $value->key);
        }
    }

    public function testPartialReportDistinguishesEmptyFromNotVisible(): void
    {
        $report = $this->parseFixture('report_partial');

        self::assertSame('Amatak', $report->playerName);
        self::assertSame([33, 48, 2], [$report->sysX, $report->sysY, $report->position]);
        self::assertSame(0, $report->defensePercent);
        self::assertSame(10, $report->spyTechTarget);

        self::assertSame(SectionState::Visible, $report->sectionState(Section::Resources));
        self::assertSame(SectionState::Visible, $report->sectionState(Section::Buildings));
        self::assertSame(SectionState::Empty, $report->sectionState(Section::Fleet));
        self::assertSame(SectionState::NotVisible, $report->sectionState(Section::Defense));
        self::assertSame(SectionState::NotVisible, $report->sectionState(Section::Research));
        self::assertSame(SectionState::Visible, $report->sectionState(Section::Activity));

        self::assertSame([], $report->valuesFor(Section::Fleet));
        self::assertSame([], $report->valuesFor(Section::Defense));
        self::assertSame([], $report->valuesFor(Section::Research));
        self::assertCount(8, $report->valuesFor(Section::Buildings));
        self::assertCount(6, $report->valuesFor(Section::Activity));
        self::assertSame(19, $report->value(Section::Buildings, 'Geo-Kraftwerk')?->number);
        self::assertSame(4931, $report->value(Section::Resources, 'Metall')?->number);
        self::assertSame([], $report->unknownValues());
    }

    public function testMissingHeaderGivesUnderstandableError(): void
    {
        $text = (string) preg_replace('/^Spionagebericht .*$/m', '', self::fixture('report_full'));

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('Kopfzeile');
        $this->parser->parse($text);
    }

    public function testMissingTimeGivesUnderstandableError(): void
    {
        $text = (string) preg_replace('/^Zeit: .*$/m', '', self::fixture('report_full'));

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('Zeit');
        $this->parser->parse($text);
    }

    public function testInvalidDateGivesError(): void
    {
        $text = str_replace('Zeit: 12.12.2026, 21:59:35', 'Zeit: 31.02.2026, 21:59:35', self::fixture('report_full'));

        $this->expectException(ParseException::class);
        $this->parser->parse($text);
    }

    public function testEmptyInputGivesError(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parse("  \n \n");
    }

    public function testTwoDifferentReportsAreRejected(): void
    {
        $text = self::fixture('report_full') . "\n" . self::fixture('report_partial');

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('mehrere');
        $this->parser->parse($text);
    }

    public function testUnknownItemIsKeptAndMarked(): void
    {
        $text = str_replace("Forschungslabor\nStufe 6\n", "Forschungslabor\nStufe 6\nQuantenreaktor\nStufe 3\n", self::fixture('report_full'));

        $report = $this->parser->parse($text);

        $value = $report->value(Section::Buildings, 'Quantenreaktor');
        self::assertNotNull($value);
        self::assertSame(3, $value->number);
        self::assertFalse($value->known);
        self::assertCount(1, $report->unknownValues());
    }

    public function testOrphanLineDoesNotShiftFollowingPairs(): void
    {
        $text = str_replace("Flotte\nFrachtschiff CS-25\n", "Flotte\nRätselhafte Zeile\nFrachtschiff CS-25\n", self::fixture('report_full'));

        $report = $this->parser->parse($text);

        $orphan = $report->value(Section::Fleet, 'Rätselhafte Zeile');
        self::assertNotNull($orphan);
        self::assertSame(ValueKind::None, $orphan->kind);
        self::assertFalse($orphan->known);
        self::assertSame(5, $report->value(Section::Fleet, 'Frachtschiff CS-25')?->number);
        self::assertSame(3, $report->value(Section::Fleet, 'Korvette')?->number);
        self::assertNotEmpty($report->warnings);
    }

    public function testUnknownLineBeforeFirstSectionIsKept(): void
    {
        $text = str_replace("Abwehr: 35%\n", "Abwehr: 35%\nMondbasis vorhanden\n", self::fixture('report_full'));

        $report = $this->parser->parse($text);

        $values = $report->valuesFor(Section::Other);
        self::assertCount(1, $values);
        self::assertSame('Mondbasis vorhanden', $values[0]->key);
        self::assertFalse($values[0]->known);
    }

    public function testSectionWithoutContentIsNotTreatedAsEmpty(): void
    {
        $text = str_replace("Verteidigung\nNicht sichtbar\nForschung", "Verteidigung\nForschung", self::fixture('report_partial'));

        $report = $this->parser->parse($text);

        self::assertNull($report->sectionState(Section::Defense));
        self::assertNotEmpty($report->warnings);
    }

    public function testMissingSectionHasNoState(): void
    {
        $text = (string) preg_replace('/^Forschung\nNicht sichtbar\n/m', '', self::fixture('report_partial'));

        $report = $this->parser->parse($text);

        self::assertNull($report->sectionState(Section::Research));
    }

    public function testHandlesWindowsLineEndingsAndExtraWhitespace(): void
    {
        $text = str_replace("\n", "\r\n", self::fixture('report_full'));
        $text = str_replace("Metall\r\n", "  Metall\u{00A0} \r\n", $text);
        $text = str_replace("Kristall\r\n", "Kristall\r\n\r\n", $text);

        $report = $this->parser->parse($text);

        self::assertSame(43153, $report->value(Section::Resources, 'Metall')?->number);
        self::assertSame(20130, $report->value(Section::Resources, 'Kristall')?->number);
        self::assertSame(21, $report->value(Section::Buildings, 'Metallmine')?->number);
    }

    public function testFourPartCoordinateContainsGalaxy(): void
    {
        $text = str_replace('(70:46:3)', '(2:70:46:3)', self::fixture('report_full'));

        $report = $this->parser->parse($text);

        self::assertSame(2, $report->galaxy);
        self::assertSame([70, 46, 3], [$report->sysX, $report->sysY, $report->position]);
    }

    /** @return iterable<string, array{string}> */
    public static function dashProvider(): iterable
    {
        yield 'em dash' => ['—'];
        yield 'en dash' => ['–'];
        yield 'hyphen' => ['-'];
    }

    #[DataProvider('dashProvider')]
    public function testDashVariantsMeanEmpty(string $dash): void
    {
        $text = str_replace("Flotte\n—\n", "Flotte\n{$dash}\n", self::fixture('report_partial'));

        $report = $this->parser->parse($text);

        self::assertSame(SectionState::Empty, $report->sectionState(Section::Fleet));
    }

    public function testParsesLargeNumbers(): void
    {
        $text = str_replace("Metall\n43.153", "Metall\n1.234.567", self::fixture('report_full'));

        $report = $this->parser->parse($text);

        self::assertSame(1234567, $report->value(Section::Resources, 'Metall')?->number);
    }

    public function testMissingDefenseAndSpyTechAreOptional(): void
    {
        $text = (string) preg_replace('/^(Abwehr|Spionagetechnik): .*\n/m', '', self::fixture('report_full'));

        $report = $this->parser->parse($text);

        self::assertNull($report->defensePercent);
        self::assertNull($report->spyTechOwn);
        self::assertNull($report->spyTechTarget);
    }

    public function testSharedReportHeaderLinesAreIgnored(): void
    {
        $report = $this->parseFixture('report_shared');

        self::assertSame('Cellex', $report->playerName);
        self::assertSame([49, 34, 9], [$report->sysX, $report->sysY, $report->position]);
        self::assertSame('2026-12-11 05:58:42', $report->reportedAt->format('Y-m-d H:i:s'));
        self::assertSame([], $report->valuesFor(Section::Other));
        self::assertSame([], $report->unknownValues());
        self::assertSame([], $report->warnings);
    }

    public function testDefenseLineWithShotDownProbes(): void
    {
        $report = $this->parseFixture('report_shared');

        self::assertSame(96, $report->defensePercent);
        self::assertSame(10, $report->probesLost);
        self::assertSame(32, $report->probesSent);
        self::assertSame(15, $report->spyTechOwn);
        self::assertSame(16, $report->spyTechTarget);
    }

    public function testOwnReportHasNoProbeNumbers(): void
    {
        $report = $this->parseFixture('report_full');

        self::assertNull($report->probesLost);
        self::assertNull($report->probesSent);
    }

    public function testMultiStrandLevels(): void
    {
        $report = $this->parseFixture('report_shared');

        $wind = $report->value(Section::Buildings, 'Windkraftwerk');
        self::assertNotNull($wind);
        self::assertSame(ValueKind::Level, $wind->kind);
        self::assertSame(28, $wind->number);
        self::assertSame([28, 28, 27], $wind->levels());
        self::assertSame('Stufe 28/28/27', $wind->raw);

        $mine = $report->value(Section::Buildings, 'Metallmine');
        self::assertSame([26, 26, 25], $mine?->levels());
        self::assertSame([12], $report->value(Section::Buildings, 'Raumschiffwerft')?->levels());
        self::assertCount(10, $report->valuesFor(Section::Buildings));
    }

    public function testSharedReportFleetAndDefense(): void
    {
        $report = $this->parseFixture('report_shared');

        self::assertSame(29670, $report->value(Section::Fleet, 'Terrordrohne')?->number);
        self::assertSame(2160, $report->value(Section::Fleet, 'Zerstörer')?->number);
        self::assertCount(10, $report->valuesFor(Section::Fleet));
        self::assertSame(2, $report->value(Section::Defense, 'Großer Schildgenerator')?->number);
        self::assertSame(SectionState::NotVisible, $report->sectionState(Section::Research));
        self::assertSame(19525181, $report->value(Section::Resources, 'Metall')?->number);
        self::assertSame('mehrere Bewegungen', $report->value(Section::Activity, 'Ausgehende Kampfbewegungen')?->raw);
    }

    /** @return iterable<string, array{string, list<int>}> */
    public static function strandProvider(): iterable
    {
        yield 'one strand' => ['Stufe 26', [26]];
        yield 'two strands' => ['Stufe 26/25', [26, 25]];
        yield 'five strands' => ['Stufe 30/30/29/29/28', [30, 30, 29, 29, 28]];
        yield 'seven strands' => ['Stufe 31/31/30/30/30/29/27', [31, 31, 30, 30, 30, 29, 27]];
        yield 'with spaces' => ['Stufe 12 / 12 / 11', [12, 12, 11]];
    }

    /** @param list<int> $expected */
    #[DataProvider('strandProvider')]
    public function testAnyNumberOfStrands(string $line, array $expected): void
    {
        $text = str_replace("Metallmine\nStufe 26/26/25", "Metallmine\n{$line}", self::fixture('report_shared'));

        $report = $this->parser->parse($text);

        $mine = $report->value(Section::Buildings, 'Metallmine');
        self::assertNotNull($mine);
        self::assertSame($expected, $mine->levels());
        self::assertSame(max($expected), $mine->number);
        self::assertTrue($mine->known);
        self::assertSame([], $report->warnings);
    }

    public function testWholeCopiedPageIsReducedToTheOpenReport(): void
    {
        $report = $this->parseFixture('report_fullpage');

        self::assertSame('Flow', $report->playerName);
        self::assertSame([47, 42, 12], [$report->sysX, $report->sysY, $report->position]);
        self::assertSame('2026-12-13 10:24:54', $report->reportedAt->format('Y-m-d H:i:s'));
        self::assertSame(0, $report->defensePercent);
        self::assertSame(11, $report->spyTechTarget);
        self::assertSame(27723, $report->value(Section::Resources, 'Metall')?->number);
        self::assertCount(3, $report->valuesFor(Section::Resources));
        self::assertCount(7, $report->valuesFor(Section::Buildings));
        self::assertSame(SectionState::Empty, $report->sectionState(Section::Fleet));
        self::assertSame(SectionState::NotVisible, $report->sectionState(Section::Defense));
        self::assertSame(SectionState::NotVisible, $report->sectionState(Section::Research));
        self::assertCount(2, $report->valuesFor(Section::Activity));
        self::assertSame([], $report->unknownValues());
        self::assertSame([], $report->warnings);
    }

    public function testWholePageWithTwoOpenReportsIsRejected(): void
    {
        $text = self::fixture('report_fullpage') . "\n" . self::fixture('report_partial');

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('mehrere');
        $this->parser->parse($text);
    }

    /** @return iterable<string, array{string}> */
    public static function plainFixtures(): iterable
    {
        yield 'eigener Bericht' => ['report_full'];
        yield 'teilweise sichtbar' => ['report_partial'];
        yield 'geteilt, Multi-Minen' => ['report_shared'];
    }

    /** Pasting the whole game page gives exactly the same result as pasting only the report. */
    #[\PHPUnit\Framework\Attributes\DataProvider('plainFixtures')]
    public function testWholePageGivesSameResultAsReportAlone(string $name): void
    {
        $page = self::fixture('report_fullpage');
        $reportStart = strpos($page, "Spionagebericht Flow (47:42:12)\nNachricht von");
        $reportEnd = strpos($page, 'Impressum');
        self::assertNotFalse($reportStart);
        self::assertNotFalse($reportEnd);
        $wrapped = substr($page, 0, $reportStart) . self::fixture($name) . "\n" . substr($page, $reportEnd);

        $plain = $this->parseFixture($name);
        $fromPage = $this->parser->parse($wrapped);

        self::assertEquals($plain, $fromPage);
    }

    public function testWholePageKeepsAllStrandsOfMultiMines(): void
    {
        $page = self::fixture('report_fullpage');
        $reportStart = (int) strpos($page, "Spionagebericht Flow (47:42:12)\nNachricht von");
        $text = substr($page, 0, $reportStart)
            . str_replace('Stufe 28/28/27', 'Stufe 30/29/29/28/28/27/27', self::fixture('report_shared'));

        $report = $this->parser->parse($text);

        $wind = $report->value(Section::Buildings, 'Windkraftwerk');
        self::assertSame([30, 29, 29, 28, 28, 27, 27], $wind?->levels());
        self::assertSame(30, $wind?->number);
        self::assertSame([26, 26, 25], $report->value(Section::Buildings, 'Metallmine')?->levels());
        self::assertSame(10, $report->probesLost);
        self::assertSame(32, $report->probesSent);
        self::assertSame([], $report->warnings);
    }
}
