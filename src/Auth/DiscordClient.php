<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Config;

/**
 * Discord OAuth2 client (scopes: identify, guilds.members.read). No bot required.
 */
final class DiscordClient
{
    private const API = 'https://discord.com/api/v10';
    private const AUTHORIZE = 'https://discord.com/oauth2/authorize';
    public const SCOPES = 'identify guilds.members.read';

    public function __construct(private readonly Config $config)
    {
    }

    public function authorizeUrl(string $state): string
    {
        return self::AUTHORIZE . '?' . http_build_query([
            'client_id' => $this->config->require('DISCORD_CLIENT_ID'),
            'redirect_uri' => $this->config->require('DISCORD_REDIRECT_URI'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'state' => $state,
            'prompt' => 'none',
        ]);
    }

    /** @return array{access_token: string, refresh_token: string, expires_in: int} */
    public function exchangeCode(string $code): array
    {
        return $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->config->require('DISCORD_REDIRECT_URI'),
        ]);
    }

    /** @return array{access_token: string, refresh_token: string, expires_in: int} */
    public function refresh(string $refreshToken): array
    {
        return $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]);
    }

    /** @return array<string, mixed> */
    public function currentUser(string $accessToken): array
    {
        return $this->request('GET', '/users/@me', $accessToken);
    }

    /**
     * Membership of the current user in the configured guild, or null if not a member.
     *
     * @return array<string, mixed>|null
     */
    public function guildMember(string $accessToken): ?array
    {
        $guildId = $this->config->require('DISCORD_GUILD_ID');
        try {
            return $this->request('GET', "/users/@me/guilds/{$guildId}/member", $accessToken);
        } catch (DiscordException $e) {
            if ($e->httpStatus === 404) {
                return null;
            }
            throw $e;
        }
    }

    /**
     * @param array<string, string> $params
     * @return array{access_token: string, refresh_token: string, expires_in: int}
     */
    private function tokenRequest(array $params): array
    {
        $params['client_id'] = $this->config->require('DISCORD_CLIENT_ID');
        $params['client_secret'] = $this->config->require('DISCORD_CLIENT_SECRET');
        $data = $this->request('POST', '/oauth2/token', null, $params);
        if (!isset($data['access_token'], $data['refresh_token'], $data['expires_in'])) {
            throw new DiscordException('Unexpected token response from Discord.');
        }
        return [
            'access_token' => (string) $data['access_token'],
            'refresh_token' => (string) $data['refresh_token'],
            'expires_in' => (int) $data['expires_in'],
        ];
    }

    /**
     * @param array<string, string>|null $form
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?string $accessToken, ?array $form = null): array
    {
        $headers = ['Accept: application/json', 'User-Agent: LPB-Allianzdatenbank (1.0)'];
        if ($accessToken !== null) {
            $headers[] = 'Authorization: Bearer ' . $accessToken;
        }
        $ch = curl_init(self::API . $path);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($form !== null) {
            $options[CURLOPT_POSTFIELDS] = http_build_query($form);
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
        }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);

        if ($body === false) {
            throw new DiscordException('Discord is not reachable: ' . $error);
        }
        $data = json_decode((string) $body, true);
        if ($status < 200 || $status >= 300) {
            throw new DiscordException("Discord request {$path} failed with HTTP {$status}.", $status);
        }
        if (!is_array($data)) {
            throw new DiscordException("Invalid JSON from Discord for {$path}.");
        }
        return $data;
    }
}
