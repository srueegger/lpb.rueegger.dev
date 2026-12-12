<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Config;
use App\Core\Session;
use App\Repository\AuditLog;
use App\Repository\UserRepository;

/**
 * Login via Discord and per-request session handling.
 */
final class Auth
{
    /** Membership is re-checked with Discord at least this often. */
    private const RECHECK_HOURS = 24;
    /** If Discord is unreachable, members may continue for this long after the last successful check. */
    private const GRACE_HOURS = 48;

    /** @var array<string, mixed>|null */
    private ?array $user = null;

    public function __construct(
        private readonly Config $config,
        private readonly DiscordClient $discord,
        private readonly UserRepository $users,
        private readonly MembershipChecker $membership,
        private readonly AuditLog $audit,
    ) {
    }

    public function beginLogin(): string
    {
        $state = bin2hex(random_bytes(16));
        Session::set('oauth_state', $state);
        return $this->discord->authorizeUrl($state);
    }

    public function completeLogin(string $code, string $state): int
    {
        $expected = Session::get('oauth_state');
        Session::remove('oauth_state');
        if (!is_string($expected) || $state === '' || !hash_equals($expected, $state)) {
            throw new AuthDenied('Die Anmeldung ist abgelaufen. Bitte versuche es noch einmal.');
        }
        if ($code === '') {
            throw new AuthDenied('Die Anmeldung bei Discord wurde abgebrochen.');
        }

        try {
            $tokens = $this->discord->exchangeCode($code);
            $profile = $this->discord->currentUser($tokens['access_token']);
            $member = $this->discord->guildMember($tokens['access_token']);
        } catch (DiscordException) {
            throw new AuthDenied('Discord hat nicht geantwortet. Bitte versuche es in ein paar Minuten noch einmal.');
        }

        $discordId = (string) ($profile['id'] ?? '');
        if ($discordId === '') {
            throw new AuthDenied('Discord hat kein gültiges Profil geliefert.');
        }
        if ($member === null) {
            throw new AuthDenied('Du bist nicht Mitglied des Void Pioneers Discord-Servers.');
        }
        if (!$this->membership->hasRole($member)) {
            throw new AuthDenied('Dir fehlt die LPB-Rolle auf dem Discord-Server. Melde dich bei der Allianzleitung.');
        }
        $existing = $this->users->findByDiscordId($discordId);
        if ($existing !== null && (int) $existing['is_banned'] === 1) {
            throw new AuthDenied('Dein Zugang wurde gesperrt.');
        }

        $nick = $member['nick'] ?? null;
        $userId = $this->users->upsertProfile([
            'discord_id' => $discordId,
            'username' => (string) ($profile['username'] ?? $discordId),
            'display_name' => is_string($nick) && $nick !== ''
                ? $nick
                : (is_string($profile['global_name'] ?? null) ? $profile['global_name'] : null),
            'avatar' => is_string($profile['avatar'] ?? null) ? $profile['avatar'] : null,
            'is_admin' => $this->membership->isAdmin($discordId),
        ]);
        $this->membership->storeTokens($userId, $tokens);
        $this->users->markRolesChecked($userId);
        $this->audit->record($userId, 'login', 'user', $userId);

        $this->startSession($userId);
        return $userId;
    }

    /** Local development only: sign in as a fake admin without Discord. */
    public function devLogin(): int
    {
        if (!$this->devLoginEnabled()) {
            throw new AuthDenied('Die Entwickleranmeldung ist deaktiviert.');
        }
        $userId = $this->users->upsertProfile([
            'discord_id' => 'dev-local',
            'username' => 'entwickler',
            'display_name' => 'Entwickler (lokal)',
            'avatar' => null,
            'is_admin' => true,
        ]);
        $this->users->markRolesChecked($userId);
        $this->startSession($userId);
        return $userId;
    }

    public function devLoginEnabled(): bool
    {
        return $this->config->isLocal() && $this->config->bool('DEV_LOGIN');
    }

    private function startSession(int $userId): void
    {
        $this->user = null;
        Session::regenerate();
        Session::set('user_id', $userId);
    }

    public function logout(): void
    {
        Session::destroy();
        $this->user = null;
    }

    /**
     * Returns the logged-in user, re-checking the Discord role when due.
     *
     * @return array<string, mixed>|null
     */
    public function user(): ?array
    {
        if ($this->user !== null) {
            return $this->user;
        }
        $userId = Session::get('user_id');
        if (!is_int($userId)) {
            return null;
        }
        $user = $this->users->find($userId);
        if ($user === null || (int) $user['is_banned'] === 1) {
            $this->logout();
            return null;
        }

        if ($this->recheckDue($user) && $user['discord_id'] !== 'dev-local') {
            $result = $this->membership->check($user);
            if ($result === MembershipChecker::DENIED) {
                $this->audit->record($userId, 'logout_role_lost', 'user', $userId);
                $this->logout();
                Session::flash('error', 'Du wurdest abgemeldet, weil deine LPB-Rolle auf Discord nicht mehr bestätigt werden konnte.');
                return null;
            }
            if ($result === MembershipChecker::ERROR) {
                if ($this->checkOlderThan($user, self::GRACE_HOURS)) {
                    $this->logout();
                    Session::flash('error', 'Deine Rolle konnte nicht bei Discord geprüft werden. Bitte melde dich neu an.');
                    return null;
                }
                Session::set('role_retry_after', time() + 900);
            }
            $user = $this->users->find($userId) ?? $user;
        }

        $user['is_admin'] = $this->membership->isAdmin((string) $user['discord_id']) || $user['discord_id'] === 'dev-local';
        $this->user = $user;
        return $user;
    }

    /** @param array<string, mixed> $user */
    private function recheckDue(array $user): bool
    {
        $retryAfter = Session::get('role_retry_after');
        if (is_int($retryAfter) && $retryAfter > time()) {
            return false;
        }
        return $this->checkOlderThan($user, self::RECHECK_HOURS);
    }

    /** @param array<string, mixed> $user */
    private function checkOlderThan(array $user, int $hours): bool
    {
        $checked = $user['roles_checked_at'];
        return !is_string($checked) || strtotime($checked . ' UTC') < time() - $hours * 3600;
    }

    public function id(): ?int
    {
        $user = $this->user();
        return $user === null ? null : (int) $user['id'];
    }

    public function isAdmin(): bool
    {
        return (bool) ($this->user()['is_admin'] ?? false);
    }
}
