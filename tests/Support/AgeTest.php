<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Age;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AgeTest extends TestCase
{
    /** @return iterable<string, array{int, string, string}> */
    public static function cases(): iterable
    {
        yield 'just now' => [30, 'gerade eben', Age::FRESH];
        yield 'minutes' => [5 * 60, 'vor 5 Min.', Age::FRESH];
        yield 'hours' => [3 * 3600 + 120, 'vor 3 Std.', Age::FRESH];
        yield 'just under a day' => [86399, 'vor 23 Std.', Age::FRESH];
        yield 'one day' => [86400, 'vor 1 Tag', Age::AGING];
        yield 'three days' => [3 * 86400, 'vor 3 Tagen', Age::AGING];
        yield 'over three days' => [3 * 86400 + 1, 'vor 3 Tagen', Age::STALE];
        yield 'months' => [90 * 86400, 'vor 3 Monaten', Age::STALE];
        yield 'future' => [-3600, 'in der Zukunft', Age::FRESH];
    }

    #[DataProvider('cases')]
    public function testDescribesAge(int $secondsAgo, string $text, string $level): void
    {
        $now = new \DateTimeImmutable('2026-12-12 22:00:00 UTC');
        $then = $now->modify(sprintf('%+d seconds', -$secondsAgo));

        $age = Age::between($then, $now);

        self::assertSame($text, $age->text);
        self::assertSame($level, $age->level);
    }
}
