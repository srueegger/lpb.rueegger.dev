<?php

declare(strict_types=1);

namespace App\Report;

/**
 * Parses a spy report that a member copied from the game by hand.
 *
 * The parser only works on pasted text. It never talks to the game.
 */
final class SpyReportParser
{
    public const TIMEZONE = 'Europe/Zurich';

    private const HEADER = '/^Spionagebericht\s+(?<name>.+?)\s*\((?<coords>\d+(?::\d+){2,3})\)$/u';
    private const TIME = '/^Zeit:\s*(?<value>\d{1,2}\.\d{1,2}\.\d{4},\s*\d{1,2}:\d{2}:\d{2})$/u';
    private const DEFENSE = '/^Abwehr:\s*(?<value>\d+)\s*%(?:\s*[•·|,-]\s*(?<lost>[\d.]+)\s+von\s+(?<sent>[\d.]+)\s+Sonden?\s+abgeschossen)?$/u';
    private const SPY_TECH = '/^Spionagetechnik:\s*(?<own>\d+)\s*\(Du\)\s*vs\.?\s*(?<target>\d+)\s*\(Ziel\)$/u';
    /** "Stufe 21" or, for multi-mines and multi-plants, one level per strand: "Stufe 28/28/27". */
    private const LEVEL = '/^Stufe\s+(?<value>\d+(?:\s*\/\s*\d+)*)$/u';
    private const AMOUNT = '/^(?<value>-?(?:\d{1,3}(?:\.\d{3})+|\d+))$/u';

    private const EMPTY_MARKERS = ['—', '–', '-'];
    private const NOT_VISIBLE = 'nicht sichtbar';

    public function parse(string $text): ParsedReport
    {
        $lines = $this->normalizeLines($text);
        if ($lines === []) {
            throw new ParseException('Der eingefügte Text ist leer.');
        }
        $lines = $this->extractReport($lines);

        $header = null;
        $timeText = null;
        $defense = null;
        $probesLost = null;
        $probesSent = null;
        $spyOwn = null;
        $spyTarget = null;
        $warnings = [];
        $values = [];
        $sections = [];

        $currentSection = null;
        $sectionLines = [];

        $finishSection = function () use (&$currentSection, &$sectionLines, &$sections, &$values, &$warnings): void {
            if ($currentSection === null) {
                return;
            }
            if (isset($sections[$currentSection->value])) {
                $warnings[] = sprintf('Der Abschnitt «%s» kommt mehrfach vor.', $currentSection->heading());
            }
            $state = $this->parseSection($currentSection, $sectionLines, $values, $warnings);
            if ($state !== null) {
                $sections[$currentSection->value] = $state;
            }
            $currentSection = null;
            $sectionLines = [];
        };

        foreach ($lines as $line) {
            if ($this->isIgnored($line)) {
                continue;
            }

            if (preg_match(self::HEADER, $line, $m) === 1) {
                $current = ['name' => $m['name'], 'coords' => $m['coords']];
                if ($header !== null && $header !== $current) {
                    throw new ParseException(
                        'Der Text enthält mehrere verschiedene Spionageberichte. Bitte füge jeweils nur einen Bericht ein.'
                    );
                }
                $header = $current;
                continue;
            }

            if (preg_match(self::TIME, $line, $m) === 1) {
                if ($timeText !== null && $timeText !== $m['value']) {
                    throw new ParseException(
                        'Der Text enthält mehrere Zeitangaben. Bitte füge jeweils nur einen Bericht ein.'
                    );
                }
                $timeText = $m['value'];
                continue;
            }

            if ($currentSection === null && preg_match(self::DEFENSE, $line, $m) === 1) {
                $defense = (int) $m['value'];
                if (($m['sent'] ?? '') !== '') {
                    $probesLost = (int) str_replace('.', '', $m['lost']);
                    $probesSent = (int) str_replace('.', '', $m['sent']);
                }
                continue;
            }

            if ($currentSection === null && preg_match(self::SPY_TECH, $line, $m) === 1) {
                $spyOwn = (int) $m['own'];
                $spyTarget = (int) $m['target'];
                continue;
            }

            $section = Section::fromHeading($line);
            if ($section !== null) {
                $finishSection();
                $currentSection = $section;
                continue;
            }

            if ($currentSection === null) {
                $values[] = new ReportValue(Section::Other, $line, null, null, ValueKind::None, false);
                continue;
            }

            $sectionLines[] = $line;
        }
        $finishSection();

        if ($header === null) {
            throw new ParseException(
                'Die Kopfzeile «Spionagebericht Name (X:Y:Position)» wurde nicht gefunden. '
                . 'Bitte kopiere den ganzen Bericht inklusive Titel.'
            );
        }
        if ($timeText === null) {
            throw new ParseException(
                'Die Zeile «Zeit: TT.MM.JJJJ, HH:MM:SS» wurde nicht gefunden. '
                . 'Ohne Zeitpunkt lässt sich der Bericht nicht einordnen.'
            );
        }

        $coords = array_map('intval', explode(':', $header['coords']));
        $galaxy = count($coords) === 4 ? array_shift($coords) : null;
        [$sysX, $sysY, $position] = $coords;

        return new ParsedReport(
            playerName: $header['name'],
            galaxy: $galaxy,
            sysX: $sysX,
            sysY: $sysY,
            position: $position,
            reportedAt: $this->parseTime($timeText),
            defensePercent: $defense,
            probesLost: $probesLost,
            probesSent: $probesSent,
            spyTechOwn: $spyOwn,
            spyTechTarget: $spyTarget,
            sections: $sections,
            values: $values,
            warnings: $warnings,
        );
    }

    /** @return list<string> */
    private function normalizeLines(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Non-breaking and other unicode spaces become plain spaces.
        $text = (string) preg_replace('/[\h\x{00A0}\x{2007}\x{202F}\x{200B}\x{FEFF}]+/u', ' ', $text);

        $lines = [];
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        return $lines;
    }

    /**
     * Cuts the report out of a whole copied game page (select all, copy).
     *
     * The report starts at the last "Spionagebericht …" title before the "Zeit:" line,
     * so the message list above it is dropped. It ends with the note on activity data;
     * menus and footers after it are dropped as well. Text without a recognisable
     * report is returned unchanged, so the usual error messages still apply.
     *
     * @param list<string> $lines
     * @return list<string>
     */
    private function extractReport(array $lines): array
    {
        $timeIndex = null;
        foreach ($lines as $i => $line) {
            if (preg_match(self::TIME, $line) === 1) {
                $timeIndex = $i;
                break;
            }
        }
        if ($timeIndex === null) {
            return $lines;
        }

        $start = null;
        for ($i = $timeIndex - 1; $i >= 0; $i--) {
            if (preg_match(self::HEADER, $lines[$i]) === 1) {
                $start = $i;
                break;
            }
        }
        if ($start === null) {
            return $lines;
        }

        $end = count($lines) - 1;
        for ($i = $timeIndex + 1, $n = count($lines); $i < $n; $i++) {
            if (str_starts_with($lines[$i], 'Aktivitätsdaten sind')) {
                $end = $i;
                break;
            }
        }

        // A second report after the first one stays an error instead of being dropped silently.
        for ($i = $end + 1, $n = count($lines); $i < $n; $i++) {
            if (preg_match(self::TIME, $lines[$i]) === 1) {
                throw new ParseException(
                    'Der Text enthält mehrere Spionageberichte. Bitte füge jeweils nur einen Bericht ein.'
                );
            }
        }

        return array_slice($lines, $start, $end - $start + 1);
    }

    /** Buttons and meta lines of the game UI, in own and in shared reports. */
    private const IGNORED_LINES = ['Eigene Aktion', 'Erneut scannen', 'Beute holen', 'Kampf simulieren', 'Adressbuch', 'Mit Allianz teilen'];

    private function isIgnored(string $line): bool
    {
        return in_array($line, self::IGNORED_LINES, true)
            || str_starts_with($line, 'Nachricht von ')
            || str_starts_with($line, 'geteilt von ')
            || str_starts_with($line, 'Geteilt von ')
            || str_starts_with($line, 'Letztes Update:')
            || str_starts_with($line, 'Adressbuch')
            || str_starts_with($line, 'Aktivitätsdaten sind');
    }

    private function parseTime(string $value): \DateTimeImmutable
    {
        $value = (string) preg_replace('/,\s*/', ', ', $value);
        $tz = new \DateTimeZone(self::TIMEZONE);
        $date = \DateTimeImmutable::createFromFormat('!d.m.Y, H:i:s', $value, $tz);
        $errors = \DateTimeImmutable::getLastErrors();
        $hasProblems = $errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
        if ($date === false || $hasProblems) {
            throw new ParseException("Die Zeitangabe «{$value}» ist kein gültiges Datum.");
        }
        return $date;
    }

    /**
     * @param list<string> $lines
     * @param list<ReportValue> $values
     * @param list<string> $warnings
     */
    private function parseSection(Section $section, array $lines, array &$values, array &$warnings): ?SectionState
    {
        if ($lines === []) {
            $warnings[] = sprintf(
                'Der Abschnitt «%s» hat keinen Inhalt. Er wird als «unbekannt» behandelt.',
                $section->heading()
            );
            return null;
        }

        if (count($lines) === 1) {
            if (in_array($lines[0], self::EMPTY_MARKERS, true)) {
                return SectionState::Empty;
            }
            if (mb_strtolower($lines[0]) === self::NOT_VISIBLE) {
                return SectionState::NotVisible;
            }
        }

        $count = count($lines);
        $i = 0;
        while ($i < $count) {
            $name = $lines[$i];
            $next = $lines[$i + 1] ?? null;
            $nameKnown = KnownItems::isKnown($section, $name);

            if ($next === null || KnownItems::isKnown($section, $next)) {
                $values[] = new ReportValue($section, $name, null, null, ValueKind::None, false);
                $warnings[] = sprintf('Zeile «%s» im Abschnitt «%s» hat keinen Wert.', $name, $section->heading());
                $i++;
                continue;
            }

            if ($section->isTextual()) {
                $values[] = new ReportValue($section, $name, $next, null, ValueKind::Text, $nameKnown);
                $i += 2;
                continue;
            }

            if (preg_match(self::LEVEL, $next, $m) === 1) {
                $levels = array_map('intval', preg_split('/\s*\/\s*/', $m['value']) ?: []);
                $values[] = new ReportValue($section, $name, $next, max($levels), ValueKind::Level, $nameKnown);
                $i += 2;
                continue;
            }

            if (preg_match(self::AMOUNT, $next, $m) === 1) {
                $number = (int) str_replace('.', '', $m['value']);
                $values[] = new ReportValue($section, $name, $next, $number, ValueKind::Amount, $nameKnown);
                $i += 2;
                continue;
            }

            // Value in an unexpected format: keep it as text and flag it.
            $values[] = new ReportValue($section, $name, $next, null, ValueKind::Text, false);
            $warnings[] = sprintf(
                'Wert «%s» für «%s» im Abschnitt «%s» hat ein unerwartetes Format.',
                $next,
                $name,
                $section->heading()
            );
            $i += 2;
        }

        return SectionState::Visible;
    }
}
