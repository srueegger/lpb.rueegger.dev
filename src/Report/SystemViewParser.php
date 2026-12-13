<?php

declare(strict_types=1);

namespace App\Report;

/**
 * Parses the solar system view ("Sonnensystem") that a member copied from the game by hand,
 * usually the whole page (select all, copy).
 *
 * The parser only works on pasted text. It never talks to the game.
 */
final class SystemViewParser
{
    public const POSITIONS = 16;
    /** NPC players that appear on planets for a few days. */
    public const NPC_NAMES = ['Marauder'];

    private const SYSTEM = '/^System\s+(?<x>\d+)\s*:\s*(?<y>\d+)\s+öffnen$/u';
    /** "Galaxie 1", or "G1" when the game window is narrow. */
    private const GALAXY = '/^(?:Galaxie\s+|G)(?<g>\d+)$/u';
    private const SERVER_TIME = '/^Serverzeit:\s*(?<value>\d{4}-\d{2}-\d{2}\s+\d{1,2}:\d{2}:\d{2})/u';
    private const TAG = '/^\[(?<tag>[^\[\]]{1,20})\]$/u';
    private const STATUS_SUFFIX = '/^(?<name>.+?)\s*\((?<code>[a-zA-Z ]{1,6})\)$/u';
    private const TABLE_START = '[S]';
    private const TABLE_END = ['Farben:', 'Eigene Allianz'];
    private const FREE = 'Unbewohnt';
    private const SPY_ICON = '🔎';
    private const DEBRIS = '#';

    /** Quick check whether a pasted text is a system view and not a spy report. */
    public static function looksLikeSystem(string $text): bool
    {
        return preg_match('/^\s*System\s+\d+\s*:\s*\d+\s+öffnen\s*$/mu', $text) === 1
            && preg_match('/^\s*\[S\]\s*$/mu', $text) === 1;
    }

    public function parse(string $text, ?\DateTimeImmutable $now = null): ParsedSystem
    {
        $lines = $this->normalizeLines($text);
        if ($lines === []) {
            throw new ParseException('Der eingefügte Text ist leer.');
        }

        $galaxy = null;
        $system = null;
        $serverTime = null;
        $tableStart = null;
        $systemLine = null;
        foreach ($lines as $i => $line) {
            if ($galaxy === null && preg_match(self::GALAXY, $line, $m) === 1) {
                $galaxy = (int) $m['g'];
            } elseif ($serverTime === null && preg_match(self::SERVER_TIME, $line, $m) === 1) {
                $serverTime = $m['value'];
            } elseif (preg_match(self::SYSTEM, $line, $m) === 1) {
                $current = [(int) $m['x'], (int) $m['y']];
                if ($system !== null && $system !== $current) {
                    throw new ParseException('Der Text enthält mehrere Sonnensysteme. Bitte füge jeweils nur ein System ein.');
                }
                $system = $current;
                $systemLine ??= $i;
            } elseif ($line === self::TABLE_START && $system !== null && $tableStart === null) {
                $tableStart = $i + 1;
            }
        }

        if ($system === null) {
            throw new ParseException(
                'Die Zeile «System X:Y öffnen» wurde nicht gefunden. Bitte markiere im Spiel die ganze Seite des Sonnensystems.'
            );
        }
        if ($tableStart === null) {
            throw new ParseException(
                'Die Tabelle mit den Positionen wurde nicht gefunden. Bitte markiere im Spiel die ganze Seite des Sonnensystems.'
            );
        }

        $this->assertCoordinateFields($lines, (int) $systemLine, $tableStart, $system);

        $tz = new \DateTimeZone(SpyReportParser::TIMEZONE);
        $observedAt = null;
        if ($serverTime !== null) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', (string) preg_replace('/\s+/', ' ', $serverTime), $tz);
            $observedAt = $parsed === false ? null : $parsed;
        }
        $fromText = $observedAt !== null;
        $observedAt ??= ($now ?? new \DateTimeImmutable('now'))->setTimezone($tz);

        // Collect the lines of each table row. A row starts with its number, 1 to 16, in order.
        $table = [];
        for ($i = $tableStart, $n = count($lines); $i < $n; $i++) {
            if (in_array($lines[$i], self::TABLE_END, true)) {
                break;
            }
            $table[] = $lines[$i];
        }
        $rows = $this->splitRows($table);

        $warnings = [];
        if (count($rows) !== self::POSITIONS) {
            throw new ParseException(sprintf(
                'Es wurden nur %d von 16 Positionen erkannt. Bitte markiere im Spiel die ganze Seite des Sonnensystems.',
                count($rows)
            ));
        }

        $slots = [];
        foreach ($rows as $position => $cells) {
            $slots[$position] = $this->parseRow($position, $cells, $warnings);
        }

        return new ParsedSystem($galaxy, $system[0], $system[1], $observedAt, $fromText, $slots, $warnings);
    }

    /**
     * The page shows the system that is open in two input fields above the table. Chromium
     * browsers copy their values, Firefox does not. Without them it is not certain which system
     * the table belongs to, so the paste is refused.
     *
     * @param list<string> $lines
     * @param array{int, int} $system
     */
    private function assertCoordinateFields(array $lines, int $from, int $tableStart, array $system): void
    {
        $numbers = [];
        for ($i = $from + 1; $i < $tableStart; $i++) {
            if ($lines[$i] === 'Nr.') {
                break;
            }
            if (preg_match('/^\d{1,2}$/', $lines[$i]) === 1) {
                $numbers[] = (int) $lines[$i];
            }
        }
        $fields = array_slice($numbers, -2);
        if (count($fields) !== 2) {
            throw new ParseException(
                'Die Koordinaten des Systems fehlen im eingefügten Text. Das passiert mit Firefox, der die Eingabefelder '
                . 'beim Markieren nicht mitkopiert. Bitte kopiere das System mit Google Chrome, Edge, Brave, Vivaldi oder Opera.'
            );
        }
        if ($fields !== $system) {
            throw new ParseException(sprintf(
                'Die Koordinaten passen nicht zusammen: «System %d:%d öffnen», aber angezeigt wird %d:%d. '
                . 'Bitte öffne das System im Spiel und kopiere die Seite erneut.',
                $system[0], $system[1], $fields[0], $fields[1]
            ));
        }
    }

    /**
     * Splits the table lines into the 16 rows.
     *
     * A planet can be named like a number ("2", "4"), so a line that matches the next row number
     * is not always the start of that row. All possible splits are tried and the one whose rows
     * look most like real table rows wins; on a tie the earliest row start is taken.
     *
     * @param list<string> $table
     * @return array<int, list<string>>
     */
    private function splitRows(array $table): array
    {
        $n = count($table);
        $starts = [];
        foreach ($table as $i => $line) {
            if (preg_match('/^\d{1,2}$/', $line) === 1 && (int) $line >= 1 && (int) $line <= self::POSITIONS) {
                $starts[(int) $line][] = $i;
            }
        }

        // best[row][index] = [penalty, next index] for rows row..16 when row starts at index.
        $best = [];
        for ($row = self::POSITIONS; $row >= 1; $row--) {
            foreach ($starts[$row] ?? [] as $i) {
                if ($row === self::POSITIONS) {
                    $best[$row][$i] = [self::rowPenalty(array_slice($table, $i + 1)), null];
                    continue;
                }
                $choice = null;
                foreach ($starts[$row + 1] ?? [] as $j) {
                    if ($j <= $i || !isset($best[$row + 1][$j])) {
                        continue;
                    }
                    $cost = self::rowPenalty(array_slice($table, $i + 1, $j - $i - 1)) + $best[$row + 1][$j][0];
                    if ($choice === null || $cost < $choice[0]) {
                        $choice = [$cost, $j];
                    }
                }
                if ($choice !== null) {
                    $best[$row][$i] = $choice;
                }
            }
        }

        $start = null;
        foreach ($best[1] ?? [] as $i => $entry) {
            if ($start === null || $entry[0] < $best[1][$start][0]) {
                $start = $i;
            }
        }
        if ($start === null) {
            // No complete split: keep the rows that were found so the error names how many.
            $rows = [];
            $expected = 1;
            $current = null;
            foreach ($table as $line) {
                if ($expected <= self::POSITIONS && $line === (string) $expected) {
                    $current = $expected++;
                    $rows[$current] = [];
                } elseif ($current !== null) {
                    $rows[$current][] = $line;
                }
            }
            return $rows;
        }

        $rows = [];
        $i = $start;
        for ($row = 1; $row <= self::POSITIONS; $row++) {
            $next = $best[$row][$i][1];
            $rows[$row] = array_slice($table, $i + 1, $next === null ? null : $next - $i - 1);
            $i = $next;
        }
        return $rows;
    }

    /**
     * How unlike a real table row the given cells are; 0 is a clean row.
     * Order in a row: debris, alliance tag, planet, player, icons.
     *
     * @param list<string> $cells
     */
    private static function rowPenalty(array $cells): int
    {
        $penalty = 0;
        $names = [];
        $afterIcon = false;
        foreach ($cells as $cell) {
            if ($cell === self::DEBRIS) {
                $penalty += ($names !== [] || $afterIcon) ? 1 : 0;
            } elseif ($cell === self::SPY_ICON || self::isActionIcon($cell)) {
                $afterIcon = true;
            } elseif ($names === [] && preg_match(self::TAG, $cell) === 1) {
                $penalty += $afterIcon ? 1 : 0;
            } else {
                $penalty += $afterIcon ? 3 : 0;
                $names[] = $cell;
            }
        }
        $count = count($names);
        if (in_array(self::FREE, $names, true) && $count > 1) {
            $penalty += 3;
        }
        if ($count === 1 && $names !== [self::FREE]) {
            $penalty += 1;
        }
        if ($count > 2) {
            $penalty += 2 * ($count - 2);
        }
        if ($count >= 2) {
            // A status suffix belongs to the player, not the planet; a bare number is a planet.
            $penalty += preg_match(self::STATUS_SUFFIX, $names[0]) === 1 ? 1 : 0;
            $penalty += preg_match('/^\d+$/', $names[$count - 1]) === 1 ? 1 : 0;
        }
        return $penalty;
    }

    /**
     * @param list<string> $cells
     * @param list<string> $warnings
     */
    private function parseRow(int $position, array $cells, array &$warnings): SystemSlot
    {
        $debris = false;
        $spyIcon = false;
        $tag = null;
        $names = [];
        foreach ($cells as $cell) {
            if ($cell === self::DEBRIS) {
                $debris = true;
            } elseif ($cell === self::SPY_ICON) {
                $spyIcon = true;
            } elseif (self::isActionIcon($cell)) {
                // Buttons such as 🔭 (relic scan, only with relic research) carry no information.
                continue;
            } elseif ($tag === null && $names === [] && preg_match(self::TAG, $cell, $m) === 1) {
                $tag = trim($m['tag']);
            } else {
                $names[] = $cell;
            }
        }

        if ($names === [self::FREE]) {
            return new SystemSlot($position, SlotKind::Free, debris: $debris);
        }
        if ($names === []) {
            if ($tag !== null || $spyIcon) {
                return new SystemSlot($position, SlotKind::Anomaly, allianceTag: $tag, debris: $debris);
            }
            return new SystemSlot($position, SlotKind::Empty, debris: $debris);
        }

        if (count($names) === 1) {
            $warnings[] = sprintf('Position %d: nur «%s» erkannt, ohne Planetennamen. Der Eintrag gilt als Spielername.', $position, $names[0]);
            $planet = null;
            $player = $names[0];
        } else {
            if (count($names) > 2) {
                $warnings[] = sprintf('Position %d hat mehr Zeilen als erwartet: %s.', $position, implode(' / ', $names));
            }
            $planet = $names[0];
            $player = $names[count($names) - 1];
        }

        $status = null;
        $code = null;
        if (preg_match(self::STATUS_SUFFIX, $player, $m) === 1) {
            $player = $m['name'];
            // "s" (much weaker than me) depends on who looks at the system, so it is not kept.
            $code = str_replace([' ', 's', 'S'], '', $m['code']);
            $code = $code === '' ? null : $code;
            $status = $code === null ? null : self::statusFromCode($code);
        }

        $kind = in_array($player, self::NPC_NAMES, true) ? SlotKind::Npc : SlotKind::Player;
        return new SystemSlot($position, $kind, $tag, $planet, $player, $status, $code, $debris);
    }

    /** A cell that holds only symbols, no letters or digits, e.g. 🔭. */
    private static function isActionIcon(string $cell): bool
    {
        return preg_match('/[\p{L}\p{N}]/u', $cell) !== 1;
    }

    /** Maps the letters behind a player name to a player status. */
    public static function statusFromCode(string $code): ?string
    {
        return match (true) {
            str_contains($code, 'u') || str_contains($code, 'U') => 'vacation',
            str_contains($code, 'i') || str_contains($code, 'I') => 'inactive',
            str_contains($code, 'n') || str_contains($code, 'N') => 'newbie',
            default => null,
        };
    }

    /** @return list<string> */
    private function normalizeLines(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = (string) preg_replace('/[\h\x{00A0}\x{2007}\x{202F}\x{200B}\x{FEFF}]+/u', ' ', $text);
        $text = str_replace("\u{FE0F}", '', $text);
        $lines = [];
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        return $lines;
    }
}
