<?php
/** @var App\Game\Research $research */
$driveNames = ['drive' => 'Triebwerktechnik', 'impulse' => 'Impulstriebwerk', 'hyperspace' => 'Hyperraumantrieb'];
?>
<h1>Schiffe und Verteidigung</h1>
<?php if (!$hasResearch): ?>
    <div class="flash flash-info">Die Werte unten sind Grundwerte. <a href="/me">Trag deine Forschung ein</a>, dann siehst du deine eigenen Werte.</div>
<?php else: ?>
    <p class="hint">Mit deiner Forschung: Waffensysteme <?= e($research->weapons) ?>, Schildsysteme <?= e($research->shields) ?>,
        Materialforschung <?= e($research->armor) ?>, Triebwerktechnik <?= e($research->drive) ?>, Impulstriebwerk <?= e($research->impulse) ?>,
        Hyperraumantrieb <?= e($research->hyperspace) ?>. <a href="/me">Ändern</a></p>
<?php endif; ?>
<section class="card">
    <h2>Schiffe</h2>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Schiff</th><th>Antrieb</th><th class="num">Geschwindigkeit</th><th class="num">Ladung</th>
            <th class="num">Verbrauch</th><th class="num">Feuerkraft</th><th class="num">Schildwert</th><th class="num">Struktur</th></tr></thead>
        <tbody>
        <?php foreach ($ships as $u): ?>
            <tr>
                <td><strong><?= e($u->name) ?></strong></td>
                <td class="muted"><?= e($driveNames[$u->drive] ?? '–') ?></td>
                <td class="num"><?= $u->speed > 0 ? e(fmt_number((int) round($u->speed * $research->speedFactor($u->drive)))) : '–' ?>
                    <?php if ($u->speed > 0 && $research->speedFactor($u->drive) > 1): ?><br><span class="muted small-num">Basis <?= e(fmt_number($u->speed)) ?></span><?php endif; ?></td>
                <td class="num"><?= $u->capacity > 0 ? e(fmt_number($u->capacity)) : '–' ?></td>
                <td class="num"><?= $u->consumption > 0 ? e(str_replace('.', ',', (string) $u->consumption)) : '–' ?></td>
                <td class="num"><?= e(fmt_number((int) round($u->firepower * $research->weaponFactor()))) ?></td>
                <td class="num"><?= e(fmt_number((int) round($u->shield * $research->shieldFactor()))) ?></td>
                <td class="num"><?= e(fmt_number((int) round($u->structure * $research->structureFactor()))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p class="hint">Verbrauch in Tritium pro Parsec. Flugzeiten hängen von der Route über Position 8 und der Galaxie ab (G1 ×2).</p>
</section>
<section class="card">
    <h2>Verteidigung</h2>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Anlage</th><th class="num">Feuerkraft</th><th class="num">Schildwert</th><th class="num">Struktur</th></tr></thead>
        <tbody>
        <?php foreach ($defenses as $u): ?>
            <tr>
                <td><strong><?= e($u->name) ?></strong></td>
                <td class="num"><?= e(fmt_number((int) round($u->firepower * $research->weaponFactor()))) ?></td>
                <td class="num"><?= e(fmt_number((int) round($u->shield * $research->shieldFactor()))) ?></td>
                <td class="num"><?= e(fmt_number((int) round($u->structure * $research->structureFactor()))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p class="hint">Mit deiner Forschung gerechnet. Nach einem verlorenen Kampf werden 60 % der zerstörten Verteidigung repariert.</p>
</section>
