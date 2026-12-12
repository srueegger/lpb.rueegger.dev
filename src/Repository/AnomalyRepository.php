<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class AnomalyRepository
{
    /** Types seen so far; offered as suggestions, any other text is allowed. */
    public const KNOWN_TYPES = ['Void-Riss', 'Pyronit-Kern'];

    private const SELECT = 'SELECT an.*, u.username AS created_by_name, u.display_name AS created_by_display
        FROM anomalies an LEFT JOIN users u ON u.id = an.created_by';

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE an.id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> active first (soonest expiry first), then expired */
    public function all(): array
    {
        return $this->db->all(
            self::SELECT . ' ORDER BY (an.valid_until IS NOT NULL AND an.valid_until < ?) ASC,
                an.valid_until IS NULL ASC, an.valid_until ASC, an.sys_x, an.sys_y, an.position',
            [Database::now()]
        );
    }

    /** @return list<array<string, mixed>> active anomalies */
    public function active(): array
    {
        return $this->db->all(
            self::SELECT . ' WHERE an.valid_until IS NULL OR an.valid_until >= ? ORDER BY an.sys_x, an.sys_y',
            [Database::now()]
        );
    }

    /** @return list<array<string, mixed>> */
    public function inSystem(?int $galaxy, int $x, int $y): array
    {
        $sql = self::SELECT . ' WHERE an.sys_x = ? AND an.sys_y = ?';
        $params = [$x, $y];
        if ($galaxy !== null) {
            $sql .= ' AND an.galaxy = ?';
            $params[] = $galaxy;
        }
        return $this->db->all($sql . ' ORDER BY an.valid_until DESC', $params);
    }

    public function create(int $galaxy, int $x, int $y, ?int $position, string $type, ?string $note, ?string $validUntil, int $userId): int
    {
        return $this->db->insert(
            'INSERT INTO anomalies (galaxy, sys_x, sys_y, position, type, note, valid_until, created_at, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$galaxy, $x, $y, $position, $type, $note, $validUntil, Database::now(), $userId]
        );
    }

    /** @return list<array<string, mixed>> active anomalies in a system */
    public function activeInSystem(int $galaxy, int $x, int $y): array
    {
        return $this->db->all(
            self::SELECT . ' WHERE an.galaxy = ? AND an.sys_x = ? AND an.sys_y = ?
                AND (an.valid_until IS NULL OR an.valid_until >= ?) ORDER BY an.position',
            [$galaxy, $x, $y, Database::now()]
        );
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM anomalies WHERE id = ?', [$id]);
    }

    public function deleteExpiredBefore(string $utc): int
    {
        return $this->db->run('DELETE FROM anomalies WHERE valid_until IS NOT NULL AND valid_until < ?', [$utc]);
    }
}
