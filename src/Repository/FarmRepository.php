<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

/**
 * Planets of inactive players as loot targets, with what the latest reports know about them.
 */
final class FarmRepository
{
    public const STATUSES = ['inactive', 'farmed'];

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * One row per planet of an inactive or farmed player outside our own, allied and NAP alliances.
     *
     * Resources come from the newest report. Fleet and defense come from the newest report in
     * which they were visible, because a report without enough probes does not show them.
     *
     * @return list<array<string, mixed>>
     */
    public function targets(): array
    {
        $rows = $this->db->all(
            "SELECT pl.id AS planet_id, pl.galaxy, pl.sys_x, pl.sys_y, pl.position, pl.name AS planet_name,
                p.id AS player_id, p.name AS player_name, p.status AS player_status, p.branch AS player_branch,
                a.id AS alliance_id, a.tag AS alliance_tag, a.diplomacy,
                r.id AS report_id, r.reported_at, r.defense_percent
             FROM planets pl
             JOIN players p ON p.id = pl.player_id
             LEFT JOIN alliances a ON a.id = p.alliance_id
             LEFT JOIN spy_reports r ON r.id = (
                SELECT r2.id FROM spy_reports r2 WHERE r2.planet_id = pl.id ORDER BY r2.reported_at DESC, r2.id DESC LIMIT 1)
             WHERE p.status IN ('inactive', 'farmed')
               AND (a.diplomacy IS NULL OR a.diplomacy NOT IN ('own', 'ally', 'nap'))"
        );
        if ($rows === []) {
            return [];
        }

        $planetIds = array_map(static fn (array $r): int => (int) $r['planet_id'], $rows);
        $in = implode(',', array_fill(0, count($planetIds), '?'));

        // Resources of the newest report per planet.
        $resources = [];
        $reportIds = array_values(array_filter(array_map(static fn (array $r): ?int => $r['report_id'] === null ? null : (int) $r['report_id'], $rows)));
        if ($reportIds !== []) {
            $rin = implode(',', array_fill(0, count($reportIds), '?'));
            foreach ($this->db->all(
                "SELECT report_id, SUM(GREATEST(value_num, 0)) AS total FROM report_values
                 WHERE report_id IN ({$rin}) AND section = 'resources' AND value_kind = 'amount' AND item_key <> 'Energie'
                 GROUP BY report_id",
                $reportIds
            ) as $v) {
                $resources[(int) $v['report_id']] = (int) $v['total'];
            }
        }

        // Newest known state of fleet and defense per planet: visible (with unit count) or empty.
        $known = [];
        foreach ($this->db->all(
            "SELECT r.planet_id, r.id AS report_id, r.reported_at, s.section, s.state,
                (SELECT COALESCE(SUM(v.value_num), 0) FROM report_values v
                 WHERE v.report_id = r.id AND v.section = s.section AND v.value_kind = 'amount') AS units
             FROM spy_reports r
             JOIN report_sections s ON s.report_id = r.id
             WHERE r.planet_id IN ({$in}) AND s.section IN ('fleet', 'defense') AND s.state IN ('visible', 'empty')
             ORDER BY r.reported_at DESC, r.id DESC",
            $planetIds
        ) as $k) {
            $key = $k['planet_id'] . ':' . $k['section'];
            $known[$key] ??= [
                'state' => $k['state'],
                'units' => $k['state'] === 'empty' ? 0 : (int) $k['units'],
                'at' => $k['reported_at'],
            ];
        }

        foreach ($rows as &$row) {
            $row['resources'] = $row['report_id'] === null ? null : ($resources[(int) $row['report_id']] ?? 0);
            $row['fleet'] = $known[$row['planet_id'] . ':fleet'] ?? null;
            $row['defense'] = $known[$row['planet_id'] . ':defense'] ?? null;
        }
        unset($row);
        return $rows;
    }
}
