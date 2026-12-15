<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class PlanetRepository
{
    private const SELECT = 'SELECT pl.*, p.name AS player_name, p.status AS player_status, p.branch AS player_branch, a.id AS alliance_id,
            a.tag AS alliance_tag, a.diplomacy, u.username AS updated_by_name, u.display_name AS updated_by_display,
            (SELECT MAX(r.reported_at) FROM spy_reports r WHERE r.planet_id = pl.id) AS last_report_at
        FROM planets pl
        LEFT JOIN players p ON p.id = pl.player_id
        LEFT JOIN alliances a ON a.id = p.alliance_id
        LEFT JOIN users u ON u.id = pl.updated_by';

    private const ORDER = ' ORDER BY pl.galaxy, pl.sys_x, pl.sys_y, pl.position';

    /**
     * Planets of a player in all galaxies, by exact player name.
     *
     * @return list<array<string, mixed>>
     */
    public function ownedByName(string $playerName): array
    {
        return $this->db->all(
            'SELECT pl.galaxy, pl.sys_x, pl.sys_y, pl.position, pl.name FROM planets pl
             JOIN players p ON p.id = pl.player_id
             WHERE p.name = ?' . self::ORDER,
            [$playerName]
        );
    }

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE pl.id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findByCoords(int $galaxy, int $x, int $y, int $position): ?array
    {
        return $this->db->one(
            self::SELECT . ' WHERE pl.galaxy = ? AND pl.sys_x = ? AND pl.sys_y = ? AND pl.position = ?',
            [$galaxy, $x, $y, $position]
        );
    }

    public function create(int $galaxy, int $x, int $y, int $position, ?int $playerId, ?int $userId, ?string $name = null): int
    {
        $now = Database::now();
        return $this->db->insert(
            'INSERT INTO planets (galaxy, sys_x, sys_y, position, player_id, name, created_at, updated_at, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$galaxy, $x, $y, $position, $playerId, $name, $now, $now, $userId]
        );
    }

    public function setOwner(int $id, ?int $playerId, ?int $userId): void
    {
        $this->db->run(
            'UPDATE planets SET player_id = ?, updated_at = ?, updated_by = ? WHERE id = ?',
            [$playerId, Database::now(), $userId, $id]
        );
    }

    public function setName(int $id, ?string $name, ?int $userId): void
    {
        $this->db->run(
            'UPDATE planets SET name = ?, updated_at = ?, updated_by = ? WHERE id = ?',
            [$name, Database::now(), $userId, $id]
        );
    }

    public function update(int $id, ?string $name, ?string $note, int $userId): void
    {
        $this->db->run(
            'UPDATE planets SET name = ?, note = ?, updated_at = ?, updated_by = ? WHERE id = ?',
            [$name, $note, Database::now(), $userId, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM planets WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public function byPlayer(int $playerId): array
    {
        return $this->db->all(self::SELECT . ' WHERE pl.player_id = ?' . self::ORDER, [$playerId]);
    }

    /** @return list<array<string, mixed>> */
    public function byAlliance(int $allianceId): array
    {
        return $this->db->all(self::SELECT . ' WHERE p.alliance_id = ?' . self::ORDER, [$allianceId]);
    }

    /** @return list<array<string, mixed>> */
    public function findByCoordinateQuery(?int $galaxy, int $x, int $y, ?int $position): array
    {
        $where = ['pl.sys_x = ?', 'pl.sys_y = ?'];
        $params = [$x, $y];
        if ($galaxy !== null) {
            $where[] = 'pl.galaxy = ?';
            $params[] = $galaxy;
        }
        if ($position !== null) {
            $where[] = 'pl.position = ?';
            $params[] = $position;
        }
        return $this->db->all(self::SELECT . ' WHERE ' . implode(' AND ', $where) . self::ORDER, $params);
    }
}
