<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class AuditLog
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @param array<string, mixed> $details */
    public function record(?int $userId, string $action, string $entityType, ?int $entityId, array $details = []): void
    {
        $this->db->run(
            'INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $action,
                $entityType,
                $entityId,
                $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                Database::now(),
            ]
        );
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit, int $offset = 0): array
    {
        return $this->db->all(
            'SELECT a.*, u.username, u.display_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
    }

    public function count(): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM audit_log');
    }
}
