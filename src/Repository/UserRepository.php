<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class UserRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findByDiscordId(string $discordId): ?array
    {
        return $this->db->one('SELECT * FROM users WHERE discord_id = ?', [$discordId]);
    }

    /**
     * Inserts or updates a user after a successful login and returns the id.
     *
     * @param array{discord_id: string, username: string, display_name: ?string, avatar: ?string, is_admin: bool} $profile
     */
    public function upsertProfile(array $profile): int
    {
        $now = Database::now();
        $existing = $this->findByDiscordId($profile['discord_id']);
        if ($existing === null) {
            return $this->db->insert(
                'INSERT INTO users (discord_id, username, display_name, avatar, is_admin, created_at, last_login_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$profile['discord_id'], $profile['username'], $profile['display_name'], $profile['avatar'],
                    (int) $profile['is_admin'], $now, $now]
            );
        }
        $this->db->run(
            'UPDATE users SET username = ?, display_name = ?, avatar = ?, is_admin = ?, last_login_at = ? WHERE id = ?',
            [$profile['username'], $profile['display_name'], $profile['avatar'], (int) $profile['is_admin'], $now,
                $existing['id']]
        );
        return (int) $existing['id'];
    }

    public function storeTokens(int $userId, ?string $accessEnc, ?string $refreshEnc, ?string $expiresAt): void
    {
        $this->db->run(
            'UPDATE users SET access_token_enc = ?, refresh_token_enc = ?, token_expires_at = ? WHERE id = ?',
            [$accessEnc, $refreshEnc, $expiresAt, $userId]
        );
    }

    public function markRolesChecked(int $userId): void
    {
        $this->db->run('UPDATE users SET roles_checked_at = ? WHERE id = ?', [Database::now(), $userId]);
    }

    public function clearTokens(int $userId): void
    {
        $this->db->run(
            'UPDATE users SET access_token_enc = NULL, refresh_token_enc = NULL, token_expires_at = NULL,
             roles_checked_at = NULL WHERE id = ?',
            [$userId]
        );
    }

    public function setPlayerName(int $userId, ?string $playerName): void
    {
        $this->db->run('UPDATE users SET player_name = ? WHERE id = ?', [$playerName, $userId]);
    }

    public function setBanned(int $userId, bool $banned): void
    {
        $this->db->run('UPDATE users SET is_banned = ? WHERE id = ?', [(int) $banned, $userId]);
        if ($banned) {
            $this->clearTokens($userId);
        }
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->all(
            'SELECT u.*, (SELECT COUNT(*) FROM spy_reports r WHERE r.uploaded_by = u.id) AS report_count,
                (SELECT COUNT(*) FROM system_scans s WHERE s.uploaded_by = u.id) AS system_count,
                (SELECT COUNT(*) FROM system_scans s WHERE s.uploaded_by = u.id AND s.manual = 1) AS system_manual_count,
                NULLIF(GREATEST(COALESCE(u.last_login_at, \'1970-01-01\'),
                    COALESCE((SELECT MAX(a.created_at) FROM audit_log a WHERE a.user_id = u.id), \'1970-01-01\')),
                    \'1970-01-01\') AS last_activity_at
             FROM users u ORDER BY last_activity_at IS NULL, last_activity_at DESC'
        );
    }

    /** @return list<array<string, mixed>> users whose membership check is older than the given UTC time */
    public function dueForRoleCheck(string $olderThan): array
    {
        return $this->db->all(
            'SELECT * FROM users WHERE is_banned = 0 AND refresh_token_enc IS NOT NULL
             AND (roles_checked_at IS NULL OR roles_checked_at < ?)',
            [$olderThan]
        );
    }
}
