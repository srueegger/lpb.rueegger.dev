<?php

declare(strict_types=1);

/**
 * Template helpers. All output must go through e() unless it is trusted markup produced here.
 */

use App\Core\Csrf;
use App\Support\Age;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function utc_to_local(?string $utc): ?DateTimeImmutable
{
    if ($utc === null || $utc === '') {
        return null;
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Zurich'));
}

function fmt_datetime(?string $utc, bool $seconds = false): string
{
    $date = utc_to_local($utc);
    return $date === null ? '–' : $date->format($seconds ? 'd.m.Y, H:i:s' : 'd.m.Y, H:i');
}

/** Relative age badge with colour: green < 24 h, yellow up to 3 days, red older. */
function age_badge(?string $utc, string $prefix = ''): string
{
    $date = utc_to_local($utc);
    if ($date === null) {
        return '<span class="age age-none">unbekannt</span>';
    }
    $age = Age::between($date, new DateTimeImmutable('now'));
    return sprintf(
        '<span class="age age-%s" data-tip="%s">%s%s</span>',
        e($age->level),
        e($date->format('d.m.Y, H:i:s')),
        e($prefix),
        e($age->text)
    );
}

/** Relative age as plain text, e.g. for tooltips. */
function age_text(?string $utc): string
{
    $date = utc_to_local($utc);
    return $date === null ? 'unbekannt' : Age::between($date, new DateTimeImmutable('now'))->text;
}

function fmt_number(int|string|null $value): string
{
    return $value === null || $value === '' ? '–' : number_format((int) $value, 0, ',', '.');
}

/** @param array<string, mixed> $row with galaxy, sys_x, sys_y, position */
function coords(array $row, bool $withGalaxy = false): string
{
    $text = sprintf('%d:%d:%d', $row['sys_x'], $row['sys_y'], $row['position']);
    return $withGalaxy ? sprintf('G%d · %s', $row['galaxy'], $text) : $text;
}

function user_name(?string $display, ?string $username): string
{
    return (string) ($display ?: $username ?: 'unbekannt');
}

/** "geändert von … am …" line. */
function changed_by(?string $updatedAt, ?string $display, ?string $username): string
{
    if ($updatedAt === null) {
        return '';
    }
    return sprintf(
        '<p class="meta">Geändert von %s am %s %s</p>',
        e(user_name($display, $username)),
        e(fmt_datetime($updatedAt)),
        age_badge($updatedAt)
    );
}

function player_status_label(?string $status): string
{
    return $status === null ? 'unbekannt' : (App\Repository\PlayerRepository::STATUSES[$status] ?? $status);
}

function status_badge(?string $status): string
{
    return sprintf('<span class="status status-%s">%s</span>', e($status ?? 'unknown'), e(player_status_label($status)));
}

function section_state_label(?string $state): string
{
    return match ($state) {
        'visible' => 'sichtbar',
        'empty' => 'leer (nichts vorhanden)',
        'not_visible' => 'nicht sichtbar',
        default => 'unbekannt',
    };
}

/** @param array<string, mixed> $value row from report_values */
function report_value_text(array $value): string
{
    return match ($value['value_kind']) {
        'level' => level_text((string) $value['value_raw'], (int) $value['value_num']),
        'amount' => fmt_number($value['value_num']),
        'none' => '–',
        default => (string) $value['value_raw'],
    };
}

function diplomacy_badge(?string $diplomacy): string
{
    if ($diplomacy === null || $diplomacy === 'neutral') {
        return '';
    }
    $label = App\Repository\AllianceRepository::DIPLOMACY[$diplomacy] ?? $diplomacy;
    return sprintf('<span class="dip dip-%s">%s</span>', e($diplomacy), e($label));
}

/** Banner on pages of players whose alliance must not be attacked. */
function diplomacy_warning(?string $diplomacy, ?string $tag): string
{
    if (!in_array($diplomacy, App\Repository\AllianceRepository::PROTECTED, true)) {
        return '';
    }
    $text = match ($diplomacy) {
        'own' => 'Achtung: %s ist unsere eigene Allianz. Nicht angreifen!',
        'ally' => 'Achtung: Die Allianz %s ist mit uns verbündet. Nicht angreifen!',
        default => 'Achtung: Mit der Allianz %s besteht ein Nichtangriffspakt (NAP). Nicht angreifen!',
    };
    return '<div class="flash flash-danger">' . e(sprintf($text, (string) $tag)) . '</div>';
}

/**
 * Sum of lootable resources (everything in the resources section except energy).
 *
 * @param list<array<string, mixed>|App\Report\ReportValue> $values
 */
function lootable_total(array $values): int
{
    $total = 0;
    foreach ($values as $v) {
        $key = is_array($v) ? (string) $v['item_key'] : $v->key;
        $kind = is_array($v) ? (string) $v['value_kind'] : $v->kind->value;
        $num = is_array($v) ? $v['value_num'] : $v->number;
        if ($kind === 'amount' && $num !== null && $key !== 'Energie') {
            $total += max(0, (int) $num);
        }
    }
    return $total;
}

/** Badge for an expiry time: green if more than 24 hours left, yellow if less, red if expired. */
function expiry_badge(?string $utc): string
{
    $date = utc_to_local($utc);
    if ($date === null) {
        return '<span class="age age-none">ohne Ablauf</span>';
    }
    $seconds = $date->getTimestamp() - time();
    if ($seconds <= 0) {
        $age = App\Support\Age::between($date, new DateTimeImmutable('now'));
        return sprintf('<span class="age age-stale" data-tip="%s">abgelaufen %s</span>', e($date->format('d.m.Y, H:i')), e($age->text));
    }
    $minutes = intdiv($seconds, 60);
    $text = match (true) {
        $minutes < 60 => "noch {$minutes} Min.",
        $minutes < 1440 => 'noch ' . intdiv($minutes, 60) . ' Std.',
        default => 'noch ' . intdiv($minutes, 1440) . (intdiv($minutes, 1440) === 1 ? ' Tag' : ' Tage'),
    };
    return sprintf(
        '<span class="age age-%s" data-tip="läuft ab am %s">%s</span>',
        $seconds < 86400 ? 'aging' : 'fresh',
        e($date->format('d.m.Y, H:i')),
        e($text)
    );
}

/** @param array<string, mixed> $anomaly */
function anomaly_coords(array $anomaly): string
{
    $text = $anomaly['sys_x'] . ':' . $anomaly['sys_y'];
    return $anomaly['position'] === null ? $text : $text . ':' . $anomaly['position'];
}

/**
 * Link to the solar system in the game. It only opens in the member's own browser;
 * the application itself never contacts the game.
 */
function game_system_url(int $galaxy, int $x, int $y): string
{
    $template = $_ENV['GAME_SYSTEM_URL'] ?? '';
    if (!is_string($template) || $template === '') {
        $template = 'https://g{g}.void-pioneers.de/sonnensystem/?pos={x}:{y}';
    }
    return strtr($template, [
        '{g}' => (string) $galaxy,
        '{x}' => str_pad((string) $x, 2, '0', STR_PAD_LEFT),
        '{y}' => str_pad((string) $y, 2, '0', STR_PAD_LEFT),
    ]);
}

function game_system_link(int $galaxy, int $x, int $y, string $label = 'Im Spiel öffnen'): string
{
    return sprintf(
        '<a class="game-link" href="%s" target="_blank" rel="noopener noreferrer">%s<span aria-hidden="true"> ↗</span><span class="visually-hidden"> (neuer Tab)</span></a>',
        e(game_system_url($galaxy, $x, $y)),
        e($label)
    );
}

/** "Stufe 21", or for multi-mines "Stufe 28 / 28 / 27" (one level per strand). */
function level_text(?string $raw, ?int $number): string
{
    if ($raw !== null && preg_match_all('/\d+/', $raw, $m) > 1) {
        return 'Stufe ' . implode(' / ', $m[0]);
    }
    return 'Stufe ' . (int) $number;
}

/** "Abwehr 96 %, 10 von 32 Sonden abgeschossen" */
function defense_text(?int $percent, ?int $lost = null, ?int $sent = null): string
{
    if ($percent === null) {
        return '–';
    }
    $text = $percent . '%';
    if ($sent !== null) {
        $text .= sprintf(', %s von %s Sonden abgeschossen', fmt_number($lost ?? 0), fmt_number($sent));
    }
    return $text;
}

/** Short status marker as in the game: (i) inaktiv, (u) Urlaub, (n) Neulingsschutz, (a) abgefarmt. */
function player_status_short(?string $status): ?string
{
    return match ($status) {
        'inactive' => 'i',
        'vacation' => 'u',
        'newbie' => 'n',
        'farmed' => 'a',
        default => null,
    };
}

function player_status_suffix(?string $status, ?string $branch = null): string
{
    $short = player_status_short($status);
    $html = $short === null ? '' : sprintf(
        ' <abbr class="pstat pstat-%s tip" data-tip="%s">(%s)</abbr>',
        e($status),
        e(player_status_label($status)),
        e($short)
    );
    return $html . player_branch_icon($branch);
}

/** Icon for the research branch of a player (trader or warrior), with the name as tooltip (CSS, see .tip). */
function player_branch_icon(?string $branch): string
{
    $icons = [
        'trader' => ['Händler', '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>'],
        'warrior' => ['Krieger', '<path d="M14.5 17.5 3 6V3h3l11.5 11.5"/><path d="m13 19 6-6"/><path d="m16 16 4 4"/><path d="m19 21 2-2"/><path d="M14.5 6.5 18 3h3v3l-3.5 3.5"/><path d="m5 14 4 4"/><path d="m7 17-3 3"/><path d="m3 19 2 2"/>'],
    ];
    if ($branch === null || !isset($icons[$branch])) {
        return '';
    }
    [$label, $paths] = $icons[$branch];
    return sprintf(
        ' <span class="pbranch pbranch-%s tip" data-tip="%s" role="img" aria-label="%s">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg></span>',
        e($branch), e($label), e($label), $paths
    );
}

/** Player name with link (if known), status marker and branch icon, e.g. "SpaceRanger (i)". */
function player_link(int|string|null $playerId, ?string $name, ?string $status, ?string $branch = null): string
{
    $label = e($name ?? 'unbekannt');
    $html = $playerId === null ? $label : sprintf('<a href="/players/%d">%s</a>', (int) $playerId, $label);
    return '<span class="pname">' . $html . player_status_suffix($status, $branch) . '</span>';
}

/**
 * Describes a position of a pasted system view (planet column).
 *
 * @param array<string, mixed> $slot row of system_slots or an equivalent array
 */
function slot_kind_text(array $slot, string $observedUtc): string
{
    $planet = $slot['planet_name'] === null || $slot['planet_name'] === '' ? '' : e($slot['planet_name']) . ' ';
    return match ($slot['kind']) {
        'empty' => '<span class="muted">leer, Planet mit Voyager erschaffen</span>',
        'free' => '<span class="tag tag-free">unbewohnt</span> <span class="muted">kolonisierbar</span>',
        'none' => '<span class="muted">kein Spieler</span>',
        'npc' => $planet . '<span class="tag tag-npc">NPC</span> ' . npc_expiry_text($observedUtc),
        'hub' => $planet . '<span class="tag tag-hub" data-tip="Station des Spiels für Dienste der Embassy, Schiffshandel und Allianzkasse. Kein Spieler.">Embassy Hub</span>',
        'anomaly' => '<span class="tag tag-anomaly">Anomalie</span>'
            . ($slot['alliance_tag'] === null ? '' : ' <span class="muted">gehalten von [' . e($slot['alliance_tag']) . ']</span>'),
        default => $planet,
    };
}

/** When an NPC (Marauder) seen at this time will be gone: 48 to 72 hours later. */
function npc_expiry_text(string $observedUtc): string
{
    if (!App\Repository\SystemScanRepository::npcMayBePresent($observedUtc)) {
        return '<span class="muted">vermutlich verschwunden</span>';
    }
    $seen = new DateTimeImmutable($observedUtc, new DateTimeZone('UTC'));
    $from = utc_to_local($seen->modify('+48 hours')->format('Y-m-d H:i:s'));
    $to = utc_to_local($seen->modify('+72 hours')->format('Y-m-d H:i:s'));
    return sprintf(
        '<span class="muted">verschwindet zwischen %s und %s</span>',
        e($from->format('d.m. H:i')),
        e($to->format('d.m. H:i'))
    );
}
