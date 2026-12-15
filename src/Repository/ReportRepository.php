<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class ReportRepository
{
    private const SELECT = 'SELECT r.id, r.planet_id, r.player_id, r.player_name, r.reported_at, r.uploaded_by,
            r.uploaded_at, r.defense_percent, r.probes_sent, r.probes_lost, r.spy_tech_own, r.spy_tech_target,
            pl.galaxy, pl.sys_x, pl.sys_y, pl.position, pl.name AS planet_name,
            p.name AS current_player_name, p.status AS player_status, p.branch AS player_branch, a.id AS alliance_id, a.tag AS alliance_tag, a.diplomacy,
            u.username AS uploaded_by_name, u.display_name AS uploaded_by_display
        FROM spy_reports r
        JOIN planets pl ON pl.id = r.planet_id
        LEFT JOIN players p ON p.id = r.player_id
        LEFT JOIN alliances a ON a.id = p.alliance_id
        LEFT JOIN users u ON u.id = r.uploaded_by';

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $report = $this->db->one(self::SELECT . ' WHERE r.id = ?', [$id]);
        if ($report !== null) {
            $report['raw_text'] = $this->db->value('SELECT raw_text FROM spy_reports WHERE id = ?', [$id]);
        }
        return $report;
    }

    /** @return array<string, mixed>|null */
    public function findByPlanetAndTime(int $planetId, string $reportedAtUtc): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE r.planet_id = ? AND r.reported_at = ?', [$planetId, $reportedAtUtc]);
    }

    public function latestTimeForPlanet(int $planetId): ?string
    {
        $value = $this->db->value('SELECT MAX(reported_at) FROM spy_reports WHERE planet_id = ?', [$planetId]);
        return is_string($value) ? $value : null;
    }

    /** @return list<array<string, mixed>> newest first */
    public function forPlanet(int $planetId, int $limit = 100): array
    {
        return $this->db->all(
            self::SELECT . ' WHERE r.planet_id = ? ORDER BY r.reported_at DESC LIMIT ' . max(1, $limit),
            [$planetId]
        );
    }

    /**
     * @param list<int> $planetIds
     * @return array<int, list<array<string, mixed>>> reports per planet, newest first
     */
    public function forPlanets(array $planetIds, int $perPlanet = 50): array
    {
        $result = array_fill_keys($planetIds, []);
        if ($planetIds === []) {
            return $result;
        }
        $placeholders = implode(',', array_fill(0, count($planetIds), '?'));
        $rows = $this->db->all(
            self::SELECT . " WHERE r.planet_id IN ({$placeholders}) ORDER BY r.reported_at DESC",
            $planetIds
        );
        foreach ($rows as $row) {
            $pid = (int) $row['planet_id'];
            if (count($result[$pid]) < $perPlanet) {
                $result[$pid][] = $row;
            }
        }
        return $result;
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit, int $offset = 0): array
    {
        return $this->db->all(
            self::SELECT . ' ORDER BY r.uploaded_at DESC, r.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
    }

    public function count(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM spy_reports');
    }

    /**
     * @param list<int> $reportIds
     * @return array<int, array<string, string>> section states per report
     */
    public function sections(array $reportIds): array
    {
        $result = array_fill_keys($reportIds, []);
        if ($reportIds === []) {
            return $result;
        }
        $placeholders = implode(',', array_fill(0, count($reportIds), '?'));
        foreach ($this->db->all("SELECT * FROM report_sections WHERE report_id IN ({$placeholders})", $reportIds) as $row) {
            $result[(int) $row['report_id']][(string) $row['section']] = (string) $row['state'];
        }
        return $result;
    }

    /**
     * @param list<int> $reportIds
     * @return array<int, array<string, list<array<string, mixed>>>> values per report and section
     */
    public function values(array $reportIds): array
    {
        $result = array_fill_keys($reportIds, []);
        if ($reportIds === []) {
            return $result;
        }
        $placeholders = implode(',', array_fill(0, count($reportIds), '?'));
        $rows = $this->db->all(
            "SELECT * FROM report_values WHERE report_id IN ({$placeholders}) ORDER BY report_id, sort_order",
            $reportIds
        );
        foreach ($rows as $row) {
            $result[(int) $row['report_id']][(string) $row['section']][] = $row;
        }
        return $result;
    }

    /**
     * Planets whose newest report did not show defense or research, newest first.
     * Planets of allied or NAP alliances are left out. For each missing section the
     * time of the last report that did show it is included (null if never).
     *
     * @return list<array<string, mixed>>
     */
    public function incomplete(int $limit, int $offset = 0): array
    {
        $lastKnown = static fn (string $section): string => "(SELECT MAX(r2.reported_at) FROM spy_reports r2
                JOIN report_sections s2 ON s2.report_id = r2.id AND s2.section = '{$section}'
                WHERE r2.planet_id = r.planet_id AND s2.state IN ('visible', 'empty'))";

        return $this->db->all(
            self::SELECT_INCOMPLETE . ",
                d.state AS defense_state, rs.state AS research_state,
                {$lastKnown('defense')} AS defense_known_at,
                {$lastKnown('research')} AS research_known_at
             " . self::FROM_INCOMPLETE . '
             ORDER BY r.reported_at DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
    }

    public function countIncomplete(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) ' . self::FROM_INCOMPLETE);
    }

    private const SELECT_INCOMPLETE = 'SELECT r.id, r.planet_id, r.player_id, r.player_name, r.reported_at,
            r.spy_tech_target, r.probes_sent, r.probes_lost,
            pl.galaxy, pl.sys_x, pl.sys_y, pl.position, p.status AS player_status, p.branch AS player_branch,
            a.id AS alliance_id, a.tag AS alliance_tag, a.diplomacy';

    private const FROM_INCOMPLETE = "FROM spy_reports r
        JOIN (SELECT planet_id, MAX(reported_at) AS newest FROM spy_reports GROUP BY planet_id) latest
            ON latest.planet_id = r.planet_id AND latest.newest = r.reported_at
        JOIN planets pl ON pl.id = r.planet_id
        LEFT JOIN players p ON p.id = pl.player_id
        LEFT JOIN alliances a ON a.id = p.alliance_id
        LEFT JOIN report_sections d ON d.report_id = r.id AND d.section = 'defense'
        LEFT JOIN report_sections rs ON rs.report_id = r.id AND rs.section = 'research'
        WHERE (d.state IS NULL OR d.state = 'not_visible' OR rs.state IS NULL OR rs.state = 'not_visible')
          AND (a.diplomacy IS NULL OR a.diplomacy NOT IN ('own', 'ally', 'nap'))";

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM spy_reports WHERE id = ?', [$id]);
    }
}
