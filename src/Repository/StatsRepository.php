<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

/** Totals for the dashboard tiles on the start page. */
final class StatsRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, int> */
    public function overview(): array
    {
        $now = Database::now();
        $dayAgo = gmdate('Y-m-d H:i:s', time() - 86400);
        $row = $this->db->one(
            "SELECT
                (SELECT COUNT(*) FROM players) AS players,
                (SELECT COUNT(*) FROM players WHERE status IN ('inactive', 'farmed')) AS players_inactive,
                (SELECT COUNT(*) FROM players WHERE status = 'vacation') AS players_vacation,
                (SELECT COUNT(*) FROM alliances) AS alliances,
                (SELECT COUNT(*) FROM alliances WHERE diplomacy IN ('ally', 'nap')) AS alliances_friendly,
                (SELECT COUNT(*) FROM alliances WHERE diplomacy = 'enemy') AS alliances_enemy,
                (SELECT COUNT(*) FROM planets WHERE player_id IS NOT NULL) AS planets,
                (SELECT COUNT(*) FROM spy_reports) AS reports,
                (SELECT COUNT(*) FROM spy_reports WHERE uploaded_at >= :day1) AS reports_day,
                (SELECT COUNT(*) FROM system_latest) AS systems,
                (SELECT COUNT(*) FROM system_scans WHERE uploaded_at >= :day2) AS systems_day,
                (SELECT COALESCE(SUM(free_count), 0) FROM system_latest) AS free_positions,
                (SELECT COALESCE(SUM(debris_count), 0) FROM system_latest) AS debris,
                (SELECT COUNT(*) FROM anomalies WHERE valid_until IS NULL OR valid_until > :now) AS anomalies",
            ['day1' => $dayAgo, 'day2' => $dayAgo, 'now' => $now]
        ) ?? [];
        return array_map('intval', $row);
    }
}
