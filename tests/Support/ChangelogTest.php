<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Changelog;
use PHPUnit\Framework\TestCase;

final class ChangelogTest extends TestCase
{
    public function testParsesVersionsDatesAndItems(): void
    {
        $releases = Changelog::parse("# Changelog\n\nIntro\n\n## 1.1.0 (13.12.2026)\n\n- Neu\n- Besser\n\n## 1.0.0\n* Start\n");

        self::assertSame([
            ['version' => '1.1.0', 'date' => '13.12.2026', 'items' => ['Neu', 'Besser']],
            ['version' => '1.0.0', 'date' => null, 'items' => ['Start']],
        ], $releases);
    }

    public function testProjectChangelogIsValid(): void
    {
        $releases = Changelog::fromFile(__DIR__ . '/../../CHANGELOG.md');

        self::assertNotEmpty($releases);
        foreach ($releases as $release) {
            self::assertNotEmpty($release['items'], $release['version']);
        }
        $versions = array_column($releases, 'version');
        $sorted = $versions;
        usort($sorted, static fn (string $a, string $b): int => version_compare($b, $a));
        self::assertSame($sorted, $versions, 'Newest version must come first');
    }
}
