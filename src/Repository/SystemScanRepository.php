<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

/**
 * Pasted solar system views and their 16 positions.
 */
final class SystemScanRepository
{
    /** Marauder disappear after 48 to 72 hours. */
    public const NPC_HOURS = 72;

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function findByTime(int $galaxy, int $x, int $y, string $scannedAtUtc): ?array
    {
        return $this->db->one(
            'SELECT * FROM system_scans WHERE galaxy = ? AND sys_x = ? AND sys_y = ? AND scanned_at = ?',
            [$galaxy, $x, $y, $scannedAtUtc]
        );
    }

    public function latestTime(int $galaxy, int $x, int $y): ?string
    {
        $value = $this->db->value(
            'SELECT MAX(scanned_at) FROM system_scans WHERE galaxy = ? AND sys_x = ? AND sys_y = ?',
            [$galaxy, $x, $y]
        );
        return is_string($value) ? $value : null;
    }

    /**
     * Newest scan of a system with its slots keyed by position.
     *
     * @return array{scan: array<string, mixed>, slots: array<int, array<string, mixed>>}|null
     */
    public function latest(int $galaxy, int $x, int $y): ?array
    {
        $scan = $this->db->one(
            'SELECT s.*, u.username AS uploaded_by_name, u.display_name AS uploaded_by_display
             FROM system_scans s LEFT JOIN users u ON u.id = s.uploaded_by
             WHERE s.galaxy = ? AND s.sys_x = ? AND s.sys_y = ?
             ORDER BY s.scanned_at DESC LIMIT 1',
            [$galaxy, $x, $y]
        );
        if ($scan === null) {
            return null;
        }
        $slots = [];
        foreach ($this->db->all('SELECT * FROM system_slots WHERE scan_id = ? ORDER BY position', [$scan['id']]) as $slot) {
            $slots[(int) $slot['position']] = $slot;
        }
        return ['scan' => $scan, 'slots' => $slots];
    }

    /**
     * Most recently pasted system views with counts, newest upload first.
     *
     * @return list<array<string, mixed>>
     */
    public function latestUploads(int $limit): array
    {
        return $this->db->all(
            "SELECT s.*, u.username AS uploaded_by_name, u.display_name AS uploaded_by_display,
                SUM(sl.kind = 'player') AS player_count,
                SUM(sl.kind = 'free') AS free_count,
                SUM(sl.kind = 'npc') AS npc_count,
                SUM(sl.kind = 'anomaly') AS anomaly_count
             FROM system_scans s
             LEFT JOIN users u ON u.id = s.uploaded_by
             JOIN system_slots sl ON sl.scan_id = s.id
             GROUP BY s.id, u.username, u.display_name
             ORDER BY s.uploaded_at DESC, s.id DESC
             LIMIT " . max(1, $limit)
        );
    }

    /**
     * Newest view of every read-in system, the stalest first, to know what needs a fresh look.
     *
     * @return list<array<string, mixed>>
     */
    public function stalestFirst(int $limit, int $offset = 0): array
    {
        return $this->db->all(
            "SELECT s.*, u.username AS uploaded_by_name, u.display_name AS uploaded_by_display,
                SUM(sl.kind = 'player') AS player_count,
                SUM(sl.kind = 'free') AS free_count,
                SUM(sl.kind = 'npc') AS npc_count,
                SUM(sl.kind = 'anomaly') AS anomaly_count
             FROM system_scans s
             JOIN (SELECT galaxy, sys_x, sys_y, MAX(scanned_at) AS newest FROM system_scans GROUP BY galaxy, sys_x, sys_y) n
                ON n.galaxy = s.galaxy AND n.sys_x = s.sys_x AND n.sys_y = s.sys_y AND n.newest = s.scanned_at
             LEFT JOIN users u ON u.id = s.uploaded_by
             JOIN system_slots sl ON sl.scan_id = s.id
             GROUP BY s.id, u.username, u.display_name
             ORDER BY s.scanned_at ASC, s.galaxy, s.sys_x, s.sys_y
             LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
    }

    public function countSystems(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM (SELECT 1 FROM system_scans GROUP BY galaxy, sys_x, sys_y) t');
    }

    public function create(int $galaxy, int $x, int $y, string $scannedAtUtc, int $userId, bool $manual = false): int
    {
        return $this->db->insert(
            'INSERT INTO system_scans (galaxy, sys_x, sys_y, scanned_at, uploaded_by, uploaded_at, manual) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$galaxy, $x, $y, $scannedAtUtc, $userId, Database::now(), (int) $manual]
        );
    }

    public function addSlot(int $scanId, int $position, string $kind, ?string $tag, ?string $planet, ?string $player, ?string $statusCode, bool $debris): void
    {
        $this->db->run(
            'INSERT INTO system_slots (scan_id, position, kind, alliance_tag, planet_name, player_name, status_code, debris)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$scanId, $position, $kind, $tag, $planet === null ? null : mb_substr($planet, 0, 100),
                $player === null ? null : mb_substr($player, 0, 100), $statusCode, (int) $debris]
        );
    }

    /**
     * Summary of the newest scan per system for the galaxy map.
     *
     * @return array<string, array<string, mixed>> keyed by "x:y"
     */
    public function summaries(int $galaxy): array
    {
        $rows = $this->db->all(
            "SELECT s.sys_x, s.sys_y, s.scanned_at,
                SUM(sl.kind = 'free') AS free_count,
                SUM(sl.kind = 'empty') AS empty_count,
                SUM(sl.kind = 'npc') AS npc_count,
                SUM(sl.kind = 'anomaly') AS anomaly_count,
                SUM(sl.debris) AS debris_count
             FROM system_scans s
             JOIN (SELECT sys_x, sys_y, MAX(scanned_at) AS newest FROM system_scans WHERE galaxy = ? GROUP BY sys_x, sys_y) n
                ON n.sys_x = s.sys_x AND n.sys_y = s.sys_y AND n.newest = s.scanned_at
             JOIN system_slots sl ON sl.scan_id = s.id
             WHERE s.galaxy = ?
             GROUP BY s.id, s.sys_x, s.sys_y, s.scanned_at",
            [$galaxy, $galaxy]
        );
        $result = [];
        foreach ($rows as $row) {
            $result[$row['sys_x'] . ':' . $row['sys_y']] = $row;
        }
        return $result;
    }

    /** True while an NPC seen at this time may still be there. */
    public static function npcMayBePresent(string $scannedAtUtc, ?\DateTimeImmutable $now = null): bool
    {
        $seen = new \DateTimeImmutable($scannedAtUtc, new \DateTimeZone('UTC'));
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        return $now->getTimestamp() - $seen->getTimestamp() < self::NPC_HOURS * 3600;
    }
}
