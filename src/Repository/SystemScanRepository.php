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
     * Picks the few newest rows first, so the cost does not grow with the history.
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
             FROM (SELECT * FROM system_scans ORDER BY uploaded_at DESC, id DESC LIMIT " . max(1, $limit) . ") s
             LEFT JOIN users u ON u.id = s.uploaded_by
             JOIN system_slots sl ON sl.scan_id = s.id
             GROUP BY s.id, u.username, u.display_name
             ORDER BY s.uploaded_at DESC, s.id DESC"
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
            'SELECT l.*, u.username AS uploaded_by_name, u.display_name AS uploaded_by_display
             FROM system_latest l LEFT JOIN users u ON u.id = l.uploaded_by
             ORDER BY l.scanned_at ASC, l.galaxy, l.sys_x, l.sys_y
             LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
    }

    public function countSystems(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM system_latest');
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
     * Summary of the newest view per system for the galaxy map and the coverage.
     *
     * @return array<string, array<string, mixed>> keyed by "x:y"
     */
    public function summaries(int $galaxy): array
    {
        $result = [];
        foreach ($this->db->all(
            'SELECT sys_x, sys_y, scanned_at, manual, player_count, free_count, empty_count, npc_count, anomaly_count, debris_count
             FROM system_latest WHERE galaxy = ?',
            [$galaxy]
        ) as $row) {
            $result[$row['sys_x'] . ':' . $row['sys_y']] = $row;
        }
        return $result;
    }

    /**
     * Makes this scan the newest view of its system, unless a newer one is already known.
     * Call it after all slots of the scan are stored.
     */
    public function refreshLatest(int $scanId): void
    {
        // Assignments run left to right: scanned_at must come last, the others compare with its old value.
        $this->db->run(
            "INSERT INTO system_latest (galaxy, sys_x, sys_y, scan_id, scanned_at, uploaded_by, uploaded_at, manual,
                player_count, free_count, empty_count, npc_count, anomaly_count, debris_count)
             SELECT s.galaxy, s.sys_x, s.sys_y, s.id, s.scanned_at, s.uploaded_by, s.uploaded_at, s.manual,
                SUM(sl.kind = 'player'), SUM(sl.kind = 'free'), SUM(sl.kind = 'empty'), SUM(sl.kind = 'npc'),
                SUM(sl.kind = 'anomaly'), SUM(sl.debris)
             FROM system_scans s JOIN system_slots sl ON sl.scan_id = s.id
             WHERE s.id = ?
             GROUP BY s.id
             ON DUPLICATE KEY UPDATE
                scan_id = IF(VALUES(scanned_at) >= scanned_at, VALUES(scan_id), scan_id),
                uploaded_by = IF(VALUES(scanned_at) >= scanned_at, VALUES(uploaded_by), uploaded_by),
                uploaded_at = IF(VALUES(scanned_at) >= scanned_at, VALUES(uploaded_at), uploaded_at),
                manual = IF(VALUES(scanned_at) >= scanned_at, VALUES(manual), manual),
                player_count = IF(VALUES(scanned_at) >= scanned_at, VALUES(player_count), player_count),
                free_count = IF(VALUES(scanned_at) >= scanned_at, VALUES(free_count), free_count),
                empty_count = IF(VALUES(scanned_at) >= scanned_at, VALUES(empty_count), empty_count),
                npc_count = IF(VALUES(scanned_at) >= scanned_at, VALUES(npc_count), npc_count),
                anomaly_count = IF(VALUES(scanned_at) >= scanned_at, VALUES(anomaly_count), anomaly_count),
                debris_count = IF(VALUES(scanned_at) >= scanned_at, VALUES(debris_count), debris_count),
                scanned_at = GREATEST(VALUES(scanned_at), scanned_at)",
            [$scanId]
        );
    }

    /** Counts a contribution on the member, kept even when old history is pruned. */
    public function countContribution(int $userId, bool $manual): void
    {
        $this->db->run(
            'UPDATE users SET system_count = system_count + 1, system_manual_count = system_manual_count + ? WHERE id = ?',
            [(int) $manual, $userId]
        );
    }

    /**
     * Deletes views older than the given time that are not the newest of their system.
     * Their slots go with them (ON DELETE CASCADE). Works in batches to keep locks short.
     *
     * @return int number of deleted views
     */
    public function pruneHistory(string $olderThanUtc, int $batch = 2000): int
    {
        $deleted = 0;
        do {
            $ids = array_map('intval', array_column($this->db->all(
                'SELECT s.id FROM system_scans s
                 LEFT JOIN system_latest l ON l.scan_id = s.id
                 WHERE s.scanned_at < ? AND l.scan_id IS NULL
                 LIMIT ' . max(1, $batch),
                [$olderThanUtc]
            ), 'id'));
            if ($ids === []) {
                break;
            }
            $deleted += $this->db->run(
                'DELETE FROM system_scans WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
                $ids
            );
        } while (count($ids) === $batch);
        return $deleted;
    }

    /** True while an NPC seen at this time may still be there. */
    public static function npcMayBePresent(string $scannedAtUtc, ?\DateTimeImmutable $now = null): bool
    {
        $seen = new \DateTimeImmutable($scannedAtUtc, new \DateTimeZone('UTC'));
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        return $now->getTimestamp() - $seen->getTimestamp() < self::NPC_HOURS * 3600;
    }
}
