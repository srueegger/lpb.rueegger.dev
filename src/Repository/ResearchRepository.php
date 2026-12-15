<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;
use App\Game\Research;

final class ResearchRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public const LOOT_CHOICES = [50, 60];
    public const BRANCHES = ['trader' => 'Händler', 'warrior' => 'Krieger'];

    /** @return array{research: Research, loot_percent: ?int, branch: ?string, updated_at: string}|null */
    public function forUser(int $userId): ?array
    {
        $row = $this->db->one('SELECT * FROM user_research WHERE user_id = ?', [$userId]);
        return $row === null ? null : [
            'research' => Research::fromArray($row),
            'loot_percent' => $row['loot_percent'] === null ? null : (int) $row['loot_percent'],
            'branch' => isset(self::BRANCHES[(string) $row['branch']]) ? (string) $row['branch'] : null,
            'updated_at' => (string) $row['updated_at'],
        ];
    }

    public function save(int $userId, Research $research, ?int $lootPercent = null, ?string $branch = null): void
    {
        $branch = isset(self::BRANCHES[(string) $branch]) ? $branch : null;
        $values = $research->toArray() + ['loot_percent' => $lootPercent, 'branch' => $branch];
        $columns = array_keys($values);
        $this->db->run(
            'INSERT INTO user_research (user_id, ' . implode(', ', $columns) . ', updated_at)
             VALUES (?, ' . implode(', ', array_fill(0, count($columns), '?')) . ', ?)
             ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(static fn (string $c): string => "{$c} = VALUES({$c})", $columns))
                . ', updated_at = VALUES(updated_at)',
            [$userId, ...array_values($values), Database::now()]
        );
    }
}
