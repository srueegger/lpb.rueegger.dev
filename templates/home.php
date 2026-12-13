<section class="hero">
    <a class="button primary big" href="/reports/new">Bericht oder System einfügen</a>
</section>

<?php
$s = $stats;
$coverage = $systemTotal > 0 ? $s['systems'] / $systemTotal * 100 : 0;
$icons = [
    'player' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
    'alliance' => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
    'planet' => '<circle cx="12" cy="12" r="5.5"/><path d="M3.5 15.5c-1.6 2 .1 3 3.5 2.2 2.6-.6 6-2 9-4 3-2 5-4.3 4.6-5.7-.3-1.2-2-1.3-4.3-.7"/>',
    'system' => '<circle cx="12" cy="12" r="2.2"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="9.5"/><circle cx="18" cy="12" r="1.2"/>',
    'report' => '<circle cx="10.5" cy="10.5" r="6"/><path d="M15 15l5.5 5.5"/><path d="M8 10.5h5M10.5 8v5"/>',
    'inactive' => '<path d="M12 3v3M12 18v3M5 12H2M22 12h-3"/><circle cx="12" cy="12" r="6"/><path d="M12 9v3l2 1.5"/>',
    'anomaly' => '<path d="M12 2v4M12 18v4M2 12h4M18 12h4M5 5l2.8 2.8M16.2 16.2L19 19M5 19l2.8-2.8M16.2 7.8L19 5"/><circle cx="12" cy="12" r="2.5"/>',
    'free' => '<circle cx="12" cy="12" r="8" stroke-dasharray="3 2.5"/><path d="M12 8.5v7M8.5 12h7"/>',
];
$tiles = [
    ['player', 'Spieler', $s['players'], fmt_number($s['players_inactive']) . ' inaktiv · ' . fmt_number($s['players_vacation']) . ' im Urlaub', null],
    ['alliance', 'Allianzen', $s['alliances'], fmt_number($s['alliances_friendly']) . ' Bündnis oder NAP · ' . fmt_number($s['alliances_enemy']) . ' im Krieg', '/alliances'],
    ['planet', 'Planeten', $s['planets'], 'mit bekanntem Besitzer', '/map'],
    ['system', 'Systeme', $s['systems'], number_format($coverage, 1, ',', '') . ' % von ' . fmt_number($systemTotal) . ' · ' . fmt_number($s['systems_day']) . ' heute', '/systems'],
    ['report', 'Spionageberichte', $s['reports'], fmt_number($s['reports_day']) . ' in den letzten 24 Std.', '/reports'],
    ['inactive', 'Inaktive', $s['players_inactive'], 'Spieler zum Abholen von Ressourcen', '/inactive'],
    ['anomaly', 'Anomalien', $s['anomalies'], 'aktuell bekannt', '/anomalies'],
    ['free', 'Freie Positionen', $s['free_positions'], 'kolonisierbar · ' . fmt_number($s['debris']) . ($s['debris'] === 1 ? ' Trümmerfeld' : ' Trümmerfelder'), '/map'],
];
?>
<section class="stat-grid" aria-label="Kennzahlen">
    <?php foreach ($tiles as [$icon, $label, $value, $detail, $url]): ?>
        <?php $tag = $url === null ? 'div' : 'a'; ?>
        <<?= $tag ?> class="stat-tile stat-<?= e($icon) ?>"<?= $url === null ? '' : ' href="' . e($url) . '"' ?>>
            <svg class="stat-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><?= $icons[$icon] ?></svg>
            <span class="stat-label"><?= e($label) ?></span>
            <strong class="stat-value"><?= e(fmt_number($value)) ?></strong>
            <span class="stat-detail"><?= e($detail) ?></span>
        </<?= $tag ?>>
    <?php endforeach; ?>
</section>

<section class="card">
    <h2>Zuletzt hochgeladen</h2>
    <?= $view->partial('partials/report_table', ['reports' => $reports]) ?>
    <p><a href="/reports">Alle Berichte</a></p>
</section>

<section class="card">
    <h2>Zuletzt eingelesene Systeme</h2>
    <?= $view->partial('partials/system_scan_table', ['systems' => $systems]) ?>
    <p><a href="/systems">Alle Systeme, älteste zuerst</a></p>
</section>

<section class="card">
    <h2>Unvollständige Berichte <span class="muted">(<?= e($incompleteTotal) ?>)</span></h2>
    <?php if ($incomplete === []): ?>
        <p class="empty">Alle Berichte sind vollständig.</p>
    <?php else: ?>
        <p class="hint">Hier fehlen Verteidigung oder Forschung. Mit höherer Spionagetechnik kannst du sie vervollständigen.</p>
        <?= $view->partial('partials/incomplete_table', ['incomplete' => $incomplete]) ?>
        <?php if ($incompleteTotal > count($incomplete)): ?><p><a href="/reports/incomplete">Alle <?= e($incompleteTotal) ?> unvollständigen Berichte</a></p><?php endif; ?>
    <?php endif; ?>
</section>

<section class="legend">
    <strong>Aktualität:</strong>
    <span class="age age-fresh">unter 24 Std.</span>
    <span class="age age-aging">bis 3 Tage</span>
    <span class="age age-stale">älter</span>
</section>
