<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Config;

/**
 * Posts a short notice about new spy reports to the alliance channel.
 * Only active if DISCORD_WEBHOOK_URL is set. Failures never block saving.
 */
final class DiscordWebhook
{
    public function __construct(private readonly Config $config)
    {
    }

    public function isEnabled(): bool
    {
        return str_starts_with($this->config->get('DISCORD_WEBHOOK_URL'), 'https://discord.com/api/webhooks/')
            || str_starts_with($this->config->get('DISCORD_WEBHOOK_URL'), 'https://discordapp.com/api/webhooks/');
    }

    /**
     * @param array<string, mixed> $report row from ReportRepository::find()
     */
    public function reportSaved(array $report, int $resourcesTotal): void
    {
        if (!$this->isEnabled()) {
            return;
        }
        $payload = $this->payload($report, $resourcesTotal);

        $ch = curl_init($this->config->get('DISCORD_WEBHOOK_URL'));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4,
        ]);
        $result = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($result === false || $status >= 300) {
            error_log("Discord webhook failed with HTTP {$status}: " . curl_error($ch));
        }
    }

    /**
     * @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    public function payload(array $report, int $resourcesTotal): array
    {
        $coords = sprintf('%d:%d:%d', $report['sys_x'], $report['sys_y'], $report['position']);
        $fields = [
            ['name' => 'Stand', 'value' => fmt_datetime($report['reported_at']), 'inline' => true],
            ['name' => 'Abwehr', 'value' => $report['defense_percent'] === null ? '–' : $report['defense_percent'] . '%', 'inline' => true],
            ['name' => 'Ressourcen', 'value' => fmt_number($resourcesTotal), 'inline' => true],
        ];
        if ($report['alliance_tag'] !== null) {
            $fields[] = ['name' => 'Allianz', 'value' => (string) $report['alliance_tag'], 'inline' => true];
        }
        $warning = match ($report['diplomacy'] ?? null) {
            'own' => 'Eigene Allianz, nicht angreifen!',
            'ally' => 'Verbündete Allianz, nicht angreifen!',
            'nap' => 'NAP-Partner, nicht angreifen!',
            default => null,
        };
        if ($warning !== null) {
            $fields[] = ['name' => 'Achtung', 'value' => $warning, 'inline' => false];
        }

        return [
            'username' => 'LPB Allianzdatenbank',
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'title' => "Spionagebericht {$report['player_name']} ({$coords})",
                'url' => rtrim($this->config->get('APP_URL'), '/') . '/reports/' . $report['id'],
                'color' => $warning !== null ? 0x3ECF8E : 0x2FD3E6,
                'fields' => $fields,
                'footer' => ['text' => 'Hochgeladen von ' . user_name($report['uploaded_by_display'], $report['uploaded_by_name'])],
            ]],
        ];
    }
}
