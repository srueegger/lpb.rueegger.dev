<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Describes how old a piece of information is: "vor 3 Std." plus a freshness level.
 */
final class Age
{
    public const FRESH = 'fresh';   // younger than 24 hours
    public const AGING = 'aging';   // up to 3 days
    public const STALE = 'stale';   // older

    public function __construct(
        public readonly string $text,
        public readonly string $level,
    ) {
    }

    public static function between(\DateTimeInterface $then, \DateTimeInterface $now): self
    {
        $seconds = $now->getTimestamp() - $then->getTimestamp();

        $level = match (true) {
            $seconds < 86400 => self::FRESH,
            $seconds <= 3 * 86400 => self::AGING,
            default => self::STALE,
        };

        return new self(self::describe($seconds), $level);
    }

    private static function describe(int $seconds): string
    {
        if ($seconds < -300) {
            return 'in der Zukunft';
        }
        if ($seconds < 60) {
            return 'gerade eben';
        }
        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return "vor {$minutes} Min.";
        }
        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return "vor {$hours} Std.";
        }
        $days = intdiv($hours, 24);
        if ($days < 60) {
            return $days === 1 ? 'vor 1 Tag' : "vor {$days} Tagen";
        }
        $months = intdiv($days, 30);
        return "vor {$months} Monaten";
    }
}
