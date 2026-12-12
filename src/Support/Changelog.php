<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Reads CHANGELOG.md: "## <version> (<date>)" headings followed by "- " list items.
 */
final class Changelog
{
    /**
     * @return list<array{version: string, date: ?string, items: list<string>}>
     */
    public static function parse(string $markdown): array
    {
        $releases = [];
        $current = null;
        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            $line = rtrim($line);
            if (preg_match('/^##\s+\[?(?<version>\d+\.\d+\.\d+)\]?\s*(?:\((?<date>[^)]+)\))?/', $line, $m) === 1) {
                if ($current !== null) {
                    $releases[] = $current;
                }
                $current = ['version' => $m['version'], 'date' => ($m['date'] ?? '') !== '' ? $m['date'] : null, 'items' => []];
                continue;
            }
            if ($current !== null && preg_match('/^[-*]\s+(?<item>.+)$/', $line, $m) === 1) {
                $current['items'][] = $m['item'];
            }
        }
        if ($current !== null) {
            $releases[] = $current;
        }
        return $releases;
    }

    /** @return list<array{version: string, date: ?string, items: list<string>}> */
    public static function fromFile(string $path): array
    {
        return is_file($path) ? self::parse((string) file_get_contents($path)) : [];
    }
}
