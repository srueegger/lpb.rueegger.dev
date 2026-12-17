<?php
/** @var array<string, array> $systems @var int $min @var int $max */
$end = $max + 1; // cells run from $min to $max, each one unit wide
$labels = array_values(array_unique([$min, ...range(10, $max, 10), $max]));
$category = static function (array $s): string {
    return match (true) {
        (int) $s['has_me'] === 1 => 'me',
        (int) $s['has_enemy'] === 1 => 'enemy',
        (int) $s['has_own'] === 1 => 'own',
        (int) $s['has_protected'] === 1 => 'protected',
        (int) $s['has_inactive'] === 1 => 'inactive',
        (int) $s['planet_count'] > 0 => 'planets',
        default => 'empty',
    };
};
$mapData = [];
foreach ($systems as $key => $s) {
    $mapData[$key] = [
        'planets' => (int) $s['planet_count'],
        'players' => (string) ($s['players'] ?? ''),
        'alliances' => (string) ($s['alliances'] ?? ''),
        'anomalies' => $s['anomalies'],
        'me' => (int) $s['has_me'] === 1,
        'scan' => isset($s['scan']) ? [
            'age' => age_text($s['scan']['scanned_at']),
            'free' => (int) $s['scan']['free_count'],
            'npc' => (bool) $s['scan']['npc_active'],
        ] : null,
    ];
}
foreach (\App\Game\EmbassyHub::HUBS as $key => $hubName) {
    $mapData[$key] ??= ['planets' => 0, 'players' => '', 'alliances' => '', 'anomalies' => [], 'me' => false, 'scan' => null];
    $mapData[$key]['hub'] = $hubName;
}
?>
<div class="map-layout">
<aside class="card map-side">
    <h1>Galaxiekarte</h1>
    <div class="map-toolbar">
        <form method="get" action="/map" class="map-goto" data-map-goto>
            <?php if (count($galaxies) > 1): ?>
                <label>Galaxie
                    <select name="g" data-autosubmit>
                        <?php foreach ($galaxies as $g): ?>
                            <option value="<?= e($g) ?>"<?= $g === $galaxy ? ' selected' : '' ?>><?= e($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php else: ?>
                <input type="hidden" name="g" value="<?= e($galaxy) ?>">
            <?php endif; ?>
            <label for="goto-system">System öffnen</label>
            <input id="goto-system" name="system" placeholder="43:53" inputmode="decimal" autocomplete="off" value="<?= e($openSystem ?? '') ?>">
            <button class="button small" type="submit">Öffnen</button>
        </form>
        <div class="map-legend">
            <span><i class="sw sw-me"></i>Du</span>
            <span><i class="sw sw-own"></i>Eigene Allianz</span>
            <span><i class="sw sw-planets"></i>Planeten bekannt</span>
            <span><i class="sw sw-inactive"></i>Inaktive / abgefarmt</span>
            <span><i class="sw sw-enemy"></i>Feind</span>
            <span><i class="sw sw-protected"></i>Verbündet / NAP</span>
            <span><i class="sw sw-anomaly"></i>Anomalie</span>
            <span><i class="sw sw-npc"></i>Marauder (NPC)</span>
            <span><i class="sw sw-hub"></i>Embassy Hub</span>
            <label class="map-toggle"><input type="checkbox" data-toggle-scanned checked>
                Eingelesene Systeme ohne Spieler zeigen:</label>
            <span class="map-legend-sub"><i class="sw sw-scanned"></i>Stand bis 7 Tage</span>
            <span class="map-legend-sub"><i class="sw sw-scanned is-stale"></i>älter als 7 Tage, neu einlesen</span>
        </div>
    </div>
    <p class="hint">Jedes Feld ist ein Sonnensystem X:Y, X nach rechts, Y nach unten. Klick auf ein Feld zeigt alle 16 Positionen.</p>
    <div class="map-select" data-map-select>
        <button type="button" class="button small" data-select-start>Mehrere als leer bestätigen</button>
        <form class="map-select-bar" method="post" action="/systems/mark-empty-many" data-select-form hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="g" value="<?= e($galaxy) ?>">
            <input type="hidden" name="systems" value="">
            <p class="hint">Klicke Systeme an oder ziehe mit der Maus ein Rechteck. Nochmals klicken oder darüberziehen hebt die Auswahl auf.
                Systeme mit bekannten Spielern lassen sich nicht wählen.</p>
            <p class="map-select-count" data-select-count aria-live="polite">Noch nichts ausgewählt</p>
            <div class="map-select-actions">
                <button class="button primary small" type="submit" disabled>Als leer bestätigen</button>
                <button type="button" class="button small" data-select-cancel>Abbrechen</button>
            </div>
        </form>
    </div>
    <div class="map-planner-side" data-planner>
        <button type="button" class="button small" data-planner-start>Planetenplaner</button>
        <div class="map-planner-panel" data-planner-panel hidden>
            <h2>Planetenplaner</h2>
            <div data-planner-body aria-live="polite"><p class="muted">Rechne …</p></div>
            <button type="button" class="button small" data-planner-close>Planer schliessen</button>
        </div>
    </div>
</aside>
<section class="card map-card">
    <div class="map-wrap" data-map data-galaxy="<?= e($galaxy) ?>" data-max-select="<?= e(\App\Controller\SystemController::MAX_BULK) ?>" data-min="<?= e($min) ?>" data-max="<?= e($max) ?>"<?= $openSystem !== null ? ' data-open="' . e($openSystem) . '"' : '' ?>>
        <svg class="galaxy-map" viewBox="<?= $min - 6 ?> <?= $min - 6 ?> <?= $end - $min + 7 ?> <?= $end - $min + 7 ?>" role="img" aria-label="Galaxiekarte">
            <rect x="<?= $min ?>" y="<?= $min ?>" width="<?= $end - $min ?>" height="<?= $end - $min ?>" class="map-bg"/>
            <?php foreach (array_unique([$min, ...range(10, $max, 10), $end]) as $i): ?>
                <line x1="<?= $i ?>" y1="<?= $min ?>" x2="<?= $i ?>" y2="<?= $end ?>" class="map-grid"/>
                <line x1="<?= $min ?>" y1="<?= $i ?>" x2="<?= $end ?>" y2="<?= $i ?>" class="map-grid"/>
            <?php endforeach; ?>
            <?php foreach ($labels as $i): ?>
                <text x="<?= $i + .5 ?>" y="<?= $min - 1.5 ?>" class="map-label map-label-x"><?= e(sprintf('%02d', $i)) ?></text>
                <text x="<?= $min - 1.5 ?>" y="<?= $i + .9 ?>" class="map-label map-label-y"><?= e(sprintf('%02d', $i)) ?></text>
            <?php endforeach; ?>
            <?php foreach ($systems as $key => $s):
                $x = (int) $s['sys_x'];
                $y = (int) $s['sys_y']; ?>
                <?php if ((int) $s['planet_count'] > 0): ?>
                    <rect x="<?= $x + .05 ?>" y="<?= $y + .05 ?>" width=".9" height=".9" rx=".15" class="sys sys-<?= e($category($s)) ?>"/>
                    <?php if ((int) $s['has_me'] === 1): ?>
                        <rect x="<?= $x - .3 ?>" y="<?= $y - .3 ?>" width="1.6" height="1.6" rx=".3" class="sys-me-ring"/>
                    <?php endif; ?>
                <?php elseif (isset($s['scan'])): ?>
                    <?php $stale = strtotime($s['scan']['scanned_at'] . ' UTC') < time() - 7 * 86400; ?>
                    <rect x="<?= $x + .05 ?>" y="<?= $y + .05 ?>" width=".9" height=".9" rx=".15" class="sys-scanned<?= $stale ? ' is-stale' : '' ?>" data-cell="<?= e($x . ':' . $y) ?>"/>
                <?php endif; ?>
                <?php if (($s['scan']['npc_active'] ?? false) === true): ?>
                    <path d="M<?= $x + .5 ?> <?= $y - .15 ?> L<?= $x + 1.15 ?> <?= $y + .5 ?> L<?= $x + .5 ?> <?= $y + 1.15 ?> L<?= $x - .15 ?> <?= $y + .5 ?> Z" class="sys-npc"/>
                <?php endif; ?>
                <?php if ($s['anomalies'] !== []): ?>
                    <circle cx="<?= $x + .5 ?>" cy="<?= $y + .5 ?>" r=".62" class="sys-anomaly"/>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php foreach (\App\Game\EmbassyHub::HUBS as $key => $hubName):
                [$hx, $hy] = array_map('intval', explode(':', $key)); ?>
                <path d="M<?= $hx + .5 ?> <?= $hy - .25 ?> L<?= $hx + 1.15 ?> <?= $hy + .12 ?> L<?= $hx + 1.15 ?> <?= $hy + .88 ?> L<?= $hx + .5 ?> <?= $hy + 1.25 ?> L<?= $hx - .15 ?> <?= $hy + .88 ?> L<?= $hx - .15 ?> <?= $hy + .12 ?> Z" class="sys-hub"/>
            <?php endforeach; ?>
            <g class="map-planner" data-x="<?= $min ?>" data-y="<?= $min ?>" data-size="<?= $end - $min ?>"></g>
            <g class="map-selection"></g>
            <rect class="map-select-box" x="0" y="0" width="0" height="0" visibility="hidden"/>
            <rect class="map-cursor" x="<?= $min ?>" y="<?= $min ?>" width="1" height="1" visibility="hidden"/>
        </svg>
        <div class="map-tip" role="status" aria-live="polite" hidden></div>
    </div>
    <script type="application/json" id="map-data"><?= json_encode($mapData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</section>
</div>

<dialog id="system-dialog" class="dialog dialog-system" aria-labelledby="system-title">
    <div class="system-content"><p class="dialog-body muted">Lade System …</p></div>
</dialog>
