<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

/**
 * Aggregates planets and anomalies per solar system for the galaxy map.
 */
final class MapRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<int> */
    public function galaxies(): array
    {
        $rows = $this->db->all(
            'SELECT galaxy FROM planets UNION SELECT galaxy FROM anomalies ORDER BY galaxy'
        );
        return array_map(static fn (array $r): int => (int) $r['galaxy'], $rows);
    }

    /**
     * @return array<string, array<string, mixed>> keyed by "x:y"
     */
    public function systems(int $galaxy, ?string $myPlayerName = null): array
    {
        $rows = $this->db->all(
            "SELECT pl.sys_x, pl.sys_y, COUNT(*) AS planet_count,
                GROUP_CONCAT(DISTINCT CONCAT(p.name, CASE p.status
                    WHEN 'inactive' THEN ' (i)' WHEN 'vacation' THEN ' (u)' WHEN 'newbie' THEN ' (n)' WHEN 'farmed' THEN ' (a)'
                    ELSE '' END) ORDER BY p.name SEPARATOR ', ') AS players,
                GROUP_CONCAT(DISTINCT a.tag ORDER BY a.tag SEPARATOR ', ') AS alliances,
                MAX(a.diplomacy = 'enemy') AS has_enemy,
                MAX(a.diplomacy = 'own') AS has_own,
                MAX(p.name = ?) AS has_me,
                MAX(a.diplomacy IN ('ally', 'nap')) AS has_protected,
                MAX(p.status IN ('inactive', 'farmed')) AS has_inactive,
                MAX(r.last_report) AS last_report_at
             FROM planets pl
             LEFT JOIN players p ON p.id = pl.player_id
             LEFT JOIN alliances a ON a.id = p.alliance_id
             LEFT JOIN (SELECT planet_id, MAX(reported_at) AS last_report FROM spy_reports GROUP BY planet_id) r
                ON r.planet_id = pl.id
             WHERE pl.galaxy = ?
             GROUP BY pl.sys_x, pl.sys_y",
            [$myPlayerName ?? '', $galaxy]
        );
        $systems = [];
        foreach ($rows as $row) {
            $row['anomalies'] = [];
            $systems[$row['sys_x'] . ':' . $row['sys_y']] = $row;
        }

        $anomalies = $this->db->all(
            'SELECT sys_x, sys_y, position, type, valid_until FROM anomalies
             WHERE galaxy = ? AND (valid_until IS NULL OR valid_until >= ?)',
            [$galaxy, Database::now()]
        );
        foreach ($anomalies as $an) {
            $key = $an['sys_x'] . ':' . $an['sys_y'];
            $systems[$key] ??= [
                'sys_x' => $an['sys_x'], 'sys_y' => $an['sys_y'], 'planet_count' => 0, 'players' => null,
                'alliances' => null, 'has_enemy' => 0, 'has_own' => 0, 'has_me' => 0, 'has_protected' => 0, 'has_inactive' => 0,
                'last_report_at' => null, 'anomalies' => [],
            ];
            $systems[$key]['anomalies'][] = $an['type'] . ($an['position'] === null ? '' : ' (Position ' . $an['position'] . ')');
        }
        return $systems;
    }
}
