<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class PlayerRepository
{
    public const STATUSES = [
        'active' => 'aktiv',
        'inactive' => 'inaktiv',
        'vacation' => 'Urlaub',
        'newbie' => 'Neulingsschutz',
        'farmed' => 'abgefarmt',
    ];

    private const SELECT = 'SELECT p.*, a.tag AS alliance_tag, a.name AS alliance_name, a.diplomacy,
            u.username AS updated_by_name, u.display_name AS updated_by_display,
            (SELECT MAX(r.reported_at) FROM spy_reports r JOIN planets pl ON pl.id = r.planet_id
             WHERE pl.player_id = p.id) AS last_report_at,
            (SELECT COUNT(*) FROM planets pl WHERE pl.player_id = p.id) AS planet_count
        FROM players p
        LEFT JOIN alliances a ON a.id = p.alliance_id
        LEFT JOIN users u ON u.id = p.updated_by';

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE p.id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findByName(string $name): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE p.name = ?', [$name]);
    }

    public function create(string $name, ?int $allianceId, ?int $userId): int
    {
        $now = Database::now();
        return $this->db->insert(
            'INSERT INTO players (name, alliance_id, created_at, updated_at, updated_by) VALUES (?, ?, ?, ?, ?)',
            [$name, $allianceId, $now, $now, $userId]
        );
    }

    public function setAlliance(int $id, ?int $allianceId, int $userId): void
    {
        $this->db->run(
            'UPDATE players SET alliance_id = ?, updated_at = ?, updated_by = ? WHERE id = ?',
            [$allianceId, Database::now(), $userId, $id]
        );
    }

    public function setStatus(int $id, ?string $status, int $userId): void
    {
        $this->db->run(
            'UPDATE players SET status = ?, updated_at = ?, updated_by = ? WHERE id = ?',
            [$status, Database::now(), $userId, $id]
        );
    }

    public function update(int $id, ?string $status, ?string $note, ?int $allianceId, int $userId): void
    {
        $this->db->run(
            'UPDATE players SET status = ?, note = ?, alliance_id = ?, updated_at = ?, updated_by = ? WHERE id = ?',
            [$status, $note, $allianceId, Database::now(), $userId, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM players WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public function search(string $term): array
    {
        $like = '%' . addcslashes($term, '%_\\') . '%';
        return $this->db->all(self::SELECT . ' WHERE p.name LIKE ? ORDER BY p.name = ? DESC, p.name LIMIT 50', [$like, $term]);
    }

    /** @return list<array{id: int, name: string, alliance_tag: ?string, status: ?string}> names starting with or containing the term */
    public function suggest(string $term, int $limit = 8): array
    {
        $escaped = addcslashes($term, '%_\\');
        return $this->db->all(
            'SELECT p.id, p.name, p.status, a.tag AS alliance_tag, a.diplomacy FROM players p
             LEFT JOIN alliances a ON a.id = p.alliance_id
             WHERE p.name LIKE ? ORDER BY p.name LIKE ? DESC, p.name LIMIT ' . max(1, $limit),
            ['%' . $escaped . '%', $escaped . '%']
        );
    }

    /** @return list<array<string, mixed>> */
    public function byAlliance(int $allianceId): array
    {
        return $this->db->all(self::SELECT . ' WHERE p.alliance_id = ? ORDER BY p.name', [$allianceId]);
    }
}
