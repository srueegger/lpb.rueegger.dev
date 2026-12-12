<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Config;
use App\Service\DiscordWebhook;
use PHPUnit\Framework\TestCase;

final class DiscordWebhookTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function report(array $overrides = []): array
    {
        return $overrides + [
            'id' => 7, 'player_name' => 'Artos', 'sys_x' => 70, 'sys_y' => 46, 'position' => 3,
            'reported_at' => '2026-12-12 20:59:35', 'defense_percent' => 35, 'alliance_tag' => null,
            'diplomacy' => null, 'uploaded_by_display' => 'Sam', 'uploaded_by_name' => 'sam',
        ];
    }

    public function testDisabledWithoutValidUrl(): void
    {
        self::assertFalse((new DiscordWebhook(new Config([])))->isEnabled());
        self::assertFalse((new DiscordWebhook(new Config(['DISCORD_WEBHOOK_URL' => 'https://evil.example/hook'])))->isEnabled());
        self::assertTrue((new DiscordWebhook(new Config(['DISCORD_WEBHOOK_URL' => 'https://discord.com/api/webhooks/1/abc'])))->isEnabled());
    }

    public function testPayloadContainsReportSummaryAndNoMentions(): void
    {
        $hook = new DiscordWebhook(new Config(['APP_URL' => 'https://lpb.example/']));

        $payload = $hook->payload(self::report(), 95_205);

        self::assertSame(['parse' => []], $payload['allowed_mentions']);
        $embed = $payload['embeds'][0];
        self::assertSame('Spionagebericht Artos (70:46:3)', $embed['title']);
        self::assertSame('https://lpb.example/reports/7', $embed['url']);
        $values = array_column($embed['fields'], 'value', 'name');
        self::assertSame('12.12.2026, 21:59', $values['Stand']);
        self::assertSame('35%', $values['Abwehr']);
        self::assertSame('95.205', $values['Ressourcen']);
        self::assertArrayNotHasKey('Achtung', $values);
        self::assertSame('Hochgeladen von Sam', $embed['footer']['text']);
    }

    public function testPayloadWarnsForAllies(): void
    {
        $hook = new DiscordWebhook(new Config([]));

        $payload = $hook->payload(self::report(['alliance_tag' => 'IW', 'diplomacy' => 'ally']), 0);

        $values = array_column($payload['embeds'][0]['fields'], 'value', 'name');
        self::assertSame('IW', $values['Allianz']);
        self::assertStringContainsString('nicht angreifen', $values['Achtung']);
    }
}
