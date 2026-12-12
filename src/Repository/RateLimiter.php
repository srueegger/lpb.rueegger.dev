<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

/**
 * Fixed-window rate limiting stored in the database (works on shared hosting).
 */
final class RateLimiter
{
    public function __construct(private readonly Database $db)
    {
    }

    /** Counts a hit and returns false if the limit for this window is exceeded. */
    public function attempt(string $bucket, int $maxHits, int $windowSeconds): bool
    {
        $now = Database::now();
        $windowStartLimit = gmdate('Y-m-d H:i:s', time() - $windowSeconds);
        $this->db->run(
            'INSERT INTO rate_limits (bucket, window_start, hits) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE
                hits = IF(window_start < ?, 1, hits + 1),
                window_start = IF(window_start < ?, VALUES(window_start), window_start)',
            [$bucket, $now, $windowStartLimit, $windowStartLimit]
        );
        $hits = (int) $this->db->value('SELECT hits FROM rate_limits WHERE bucket = ?', [$bucket]);
        return $hits <= $maxHits;
    }

    public function purgeOlderThan(int $seconds): int
    {
        return $this->db->run('DELETE FROM rate_limits WHERE window_start < ?', [gmdate('Y-m-d H:i:s', time() - $seconds)]);
    }
}
