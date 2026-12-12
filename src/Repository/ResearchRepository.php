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

    /** @return array{research: Research, updated_at: string}|null */
    public function forUser(int $userId): ?array
    {
        $row = $this->db->one('SELECT * FROM user_research WHERE user_id = ?', [$userId]);
        return $row === null ? null : ['research' => Research::fromArray($row), 'updated_at' => (string) $row['updated_at']];
    }

    public function save(int $userId, Research $research): void
    {
        $values = $research->toArray();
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
