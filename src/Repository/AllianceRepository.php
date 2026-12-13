<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class AllianceRepository
{
    public const DIPLOMACY = [
        'own' => 'eigene Allianz',
        'neutral' => 'neutral',
        'ally' => 'verbündet',
        'nap' => 'NAP',
        'enemy' => 'Feind',
    ];

    /** Diplomacy states whose members must not be attacked. */
    public const PROTECTED = ['own', 'ally', 'nap'];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one(
            'SELECT a.*, u.username AS updated_by_name, u.display_name AS updated_by_display
             FROM alliances a LEFT JOIN users u ON u.id = a.updated_by WHERE a.id = ?',
            [$id]
        );
    }

    /** @return array<string, mixed>|null */
    public function findByTag(string $tag): ?array
    {
        return $this->db->one('SELECT * FROM alliances WHERE tag = ?', [$tag]);
    }

    /** Returns the id of the alliance with this tag, creating it if needed. */
    public function findOrCreate(string $tag, ?int $userId): int
    {
        $existing = $this->findByTag($tag);
        if ($existing !== null) {
            return (int) $existing['id'];
        }
        $now = Database::now();
        return $this->db->insert(
            'INSERT INTO alliances (tag, created_at, updated_at, updated_by) VALUES (?, ?, ?, ?)',
            [$tag, $now, $now, $userId]
        );
    }

    /** @return list<string> tags of the own alliance(s) */
    public function ownTags(): array
    {
        return array_map(
            static fn (array $r): string => (string) $r['tag'],
            $this->db->all("SELECT tag FROM alliances WHERE diplomacy = 'own' ORDER BY tag")
        );
    }

    /** @return list<array<string, mixed>> */
    public function allWithCounts(): array
    {
        return $this->db->all(
            'SELECT a.*, COUNT(DISTINCT p.id) AS player_count, COUNT(pl.id) AS planet_count
             FROM alliances a
             LEFT JOIN players p ON p.alliance_id = a.id
             LEFT JOIN planets pl ON pl.player_id = p.id
             GROUP BY a.id ORDER BY a.tag'
        );
    }

    /** @return list<string> */
    public function allTags(): array
    {
        return array_column($this->db->all('SELECT tag FROM alliances ORDER BY tag'), 'tag');
    }

    /** @return list<array<string, mixed>> */
    public function search(string $term): array
    {
        $like = '%' . addcslashes($term, '%_\\') . '%';
        return $this->db->all(
            'SELECT a.*, (SELECT COUNT(*) FROM players p WHERE p.alliance_id = a.id) AS player_count
             FROM alliances a WHERE a.tag LIKE ? OR a.name LIKE ? ORDER BY a.tag LIMIT 50',
            [$like, $like]
        );
    }

    /** @return list<array<string, mixed>> */
    public function suggest(string $term, int $limit = 5): array
    {
        $escaped = addcslashes($term, '%_\\');
        return $this->db->all(
            'SELECT id, tag, name, diplomacy FROM alliances WHERE tag LIKE ? OR name LIKE ?
             ORDER BY tag LIKE ? DESC, tag LIMIT ' . max(1, $limit),
            ['%' . $escaped . '%', '%' . $escaped . '%', $escaped . '%']
        );
    }

    public function update(int $id, ?string $name, string $diplomacy, ?string $note, int $userId): void
    {
        $this->db->run(
            'UPDATE alliances SET name = ?, diplomacy = ?, note = ?, updated_at = ?, updated_by = ? WHERE id = ?',
            [$name, $diplomacy, $note, Database::now(), $userId, $id]
        );
    }
}
