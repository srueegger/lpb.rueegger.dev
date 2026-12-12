<?php
/** @var array<string, array> $systems @var int $size */
$category = static function (array $s): string {
    return match (true) {
        (int) $s['has_enemy'] === 1 => 'enemy',
        (int) $s['has_protected'] === 1 => 'protected',
        (int) $s['has_inactive'] === 1 => 'inactive',
        (int) $s['planet_count'] > 0 => 'planets',
        default => 'empty',
    };
};
?>
<h1>Galaxiekarte</h1>
<section class="card">
    <div class="map-toolbar">
        <?php if (count($galaxies) > 1): ?>
            <form method="get" action="/map">
                <label>Galaxie
                    <select name="g" data-autosubmit>
                        <?php foreach ($galaxies as $g): ?>
                            <option value="<?= e($g) ?>"<?= $g === $galaxy ? ' selected' : '' ?>><?= e($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <noscript><button class="button small" type="submit">Anzeigen</button></noscript>
            </form>
        <?php else: ?>
            <span class="muted">Galaxie <?= e($galaxy) ?></span>
        <?php endif; ?>
        <div class="map-legend">
            <span><i class="sw sw-planets"></i>Planeten bekannt</span>
            <span><i class="sw sw-inactive"></i>Inaktive / abgefarmt</span>
            <span><i class="sw sw-enemy"></i>Feind</span>
            <span><i class="sw sw-protected"></i>Verbündet / NAP</span>
            <span><i class="sw sw-anomaly"></i>Anomalie</span>
        </div>
    </div>
    <p class="hint">Jedes Feld ist ein Sonnensystem X:Y (X nach rechts, Y nach unten). Ein Klick öffnet das System.
        <?= count($systems) ?> System(e) mit Einträgen.</p>
    <div class="map-wrap">
        <svg class="galaxy-map" viewBox="-6 -6 <?= $size + 7 ?> <?= $size + 7 ?>" role="img" aria-label="Galaxiekarte">
            <rect x="0" y="0" width="<?= $size ?>" height="<?= $size ?>" class="map-bg"/>
            <?php for ($i = 0; $i <= $size; $i += 10): ?>
                <line x1="<?= $i ?>" y1="0" x2="<?= $i ?>" y2="<?= $size ?>" class="map-grid"/>
                <line x1="0" y1="<?= $i ?>" x2="<?= $size ?>" y2="<?= $i ?>" class="map-grid"/>
                <?php if ($i < $size): ?>
                    <text x="<?= $i + .5 ?>" y="-1.5" class="map-label"><?= $i ?></text>
                    <text x="-1.5" y="<?= $i + 1 ?>" class="map-label map-label-y"><?= $i ?></text>
                <?php endif; ?>
            <?php endfor; ?>
            <?php foreach ($systems as $key => $s):
                $x = (int) $s['sys_x'];
                $y = (int) $s['sys_y'];
                $title = "System {$key}";
                if ((int) $s['planet_count'] > 0) {
                    $title .= "\n" . $s['planet_count'] . ' Planet(en): ' . $s['players'];
                }
                if ($s['alliances']) {
                    $title .= "\nAllianzen: " . $s['alliances'];
                }
                if ($s['anomalies'] !== []) {
                    $title .= "\nAnomalie: " . implode(', ', $s['anomalies']);
                }
                if ($s['last_report_at']) {
                    $title .= "\nLetzter Bericht: " . fmt_datetime($s['last_report_at']);
                } ?>
                <a href="/search?q=<?= e(rawurlencode($key)) ?>">
                    <title><?= e($title) ?></title>
                    <?php if ((int) $s['planet_count'] > 0): ?>
                        <rect x="<?= $x + .05 ?>" y="<?= $y + .05 ?>" width=".9" height=".9" rx=".15" class="sys sys-<?= e($category($s)) ?>"/>
                    <?php endif; ?>
                    <?php if ($s['anomalies'] !== []): ?>
                        <circle cx="<?= $x + .5 ?>" cy="<?= $y + .5 ?>" r=".62" class="sys-anomaly"/>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </svg>
    </div>
</section>
