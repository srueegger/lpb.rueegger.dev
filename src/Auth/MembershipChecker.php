<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Config;
use App\Core\Database;
use App\Repository\UserRepository;

/**
 * Checks with Discord whether a stored user still has the alliance role.
 */
final class MembershipChecker
{
    public const OK = 'ok';
    public const DENIED = 'denied';
    public const ERROR = 'error';

    public function __construct(
        private readonly Config $config,
        private readonly DiscordClient $discord,
        private readonly UserRepository $users,
        private readonly TokenCipher $cipher,
    ) {
    }

    /** @param array<string, mixed> $member Discord guild member object */
    public function hasRole(array $member): bool
    {
        $roles = $member['roles'] ?? [];
        return is_array($roles) && in_array($this->config->require('DISCORD_ROLE_ID'), $roles, true);
    }

    public function isAdmin(string $discordId): bool
    {
        return in_array($discordId, $this->config->list('ADMIN_DISCORD_IDS'), true);
    }

    /**
     * @param array<string, mixed> $user row from users
     * @return self::OK|self::DENIED|self::ERROR
     */
    public function check(array $user): string
    {
        $userId = (int) $user['id'];
        if ((int) $user['is_banned'] === 1) {
            return self::DENIED;
        }
        $refresh = is_string($user['refresh_token_enc']) ? $this->cipher->decrypt($user['refresh_token_enc']) : null;
        $access = is_string($user['access_token_enc']) ? $this->cipher->decrypt($user['access_token_enc']) : null;
        if ($refresh === null) {
            return self::DENIED;
        }

        try {
            $expiresAt = is_string($user['token_expires_at']) ? strtotime($user['token_expires_at'] . ' UTC') : 0;
            if ($access === null || $expiresAt < time() + 300) {
                $tokens = $this->discord->refresh($refresh);
                $access = $tokens['access_token'];
                $this->storeTokens($userId, $tokens);
            }
            $member = $this->discord->guildMember($access);
        } catch (DiscordException $e) {
            // 400/401 means the grant was revoked; anything else is a temporary problem.
            if (in_array($e->httpStatus, [400, 401, 403], true)) {
                $this->users->clearTokens($userId);
                return self::DENIED;
            }
            return self::ERROR;
        }

        if ($member === null || !$this->hasRole($member)) {
            $this->users->clearTokens($userId);
            return self::DENIED;
        }
        $this->users->markRolesChecked($userId);
        return self::OK;
    }

    /** @param array{access_token: string, refresh_token: string, expires_in: int} $tokens */
    public function storeTokens(int $userId, array $tokens): void
    {
        $this->users->storeTokens(
            $userId,
            $this->cipher->encrypt($tokens['access_token']),
            $this->cipher->encrypt($tokens['refresh_token']),
            gmdate('Y-m-d H:i:s', time() + $tokens['expires_in'])
        );
    }

    public static function lastCheckBefore(int $hours): string
    {
        return gmdate('Y-m-d H:i:s', time() - $hours * 3600);
    }

    public static function now(): string
    {
        return Database::now();
    }
}
