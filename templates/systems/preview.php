<?php
use App\Report\SlotKind;

/** @var App\Report\ParsedSystem $system @var int $galaxy @var array $inspection @var string $text */
$observedUtc = App\Service\ReportImporter::utc($system->observedAt);
$duplicate = $inspection['duplicate'];
$systemKey = $system->sysX . ':' . $system->sysY;
?>
<h1>Vorschau System <span class="coords"><?= e($systemKey) ?></span></h1>

<?php if ($duplicate !== null): ?>
    <div class="flash flash-info">Dieses System ist mit derselben Zeit schon gespeichert.
        <a href="/map?system=<?= e($systemKey) ?>">Auf der Karte ansehen</a></div>
<?php endif; ?>
<?php if ($inspection['outdated']): ?>
    <div class="flash flash-info">Für dieses System gibt es schon eine neuere Ansicht. Diese wird nur im Verlauf abgelegt und ändert nichts an Spielern oder Planeten.</div>
<?php endif; ?>
<?php if (!$system->observedAtFromText): ?>
    <div class="flash flash-warning">Die Serverzeit wurde nicht gefunden. Als Zeitpunkt gilt jetzt.</div>
<?php endif; ?>
<?php foreach ($system->warnings as $warning): ?>
    <div class="flash flash-warning"><?= e($warning) ?></div>
<?php endforeach; ?>

<section class="card">
    <dl class="facts">
        <div><dt>System</dt><dd class="coords"><?= e($systemKey) ?> <span class="muted">Galaxie <?= e($galaxy) ?></span></dd></div>
        <div><dt>Stand</dt><dd><?= e($system->observedAt->format('d.m.Y, H:i:s')) ?> <?= age_badge($observedUtc) ?></dd></div>
        <div><dt>Spieler</dt><dd><?= count($system->ofKind(SlotKind::Player)) ?></dd></div>
        <div><dt>Kolonisierbar</dt><dd><?= count($system->ofKind(SlotKind::Free)) ?></dd></div>
    </dl>

    <h2>Änderungen</h2>
    <?php if ($inspection['changes'] === []): ?>
        <p class="muted">Keine Änderungen an Spielern, Allianzen oder Planeten. Die Ansicht wird trotzdem gespeichert.</p>
    <?php else: ?>
        <ul class="change-list">
            <?php foreach ($inspection['changes'] as $change): ?><li><?= e($change) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($duplicate === null): ?>
        <form action="/systems/save" method="post" class="save-form">
            <?= csrf_field() ?>
            <input type="hidden" name="report" value="<?= e($text) ?>">
            <div class="row">
                <button class="button primary" type="submit">System speichern</button>
                <a class="button" href="/reports/new">Abbrechen</a>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Positionen</h2>
    <?= $view->partial('partials/system_slots', [
        'x' => $system->sysX,
        'y' => $system->sysY,
        'observedUtc' => $observedUtc,
        'knownAnomalies' => $inspection['known_anomalies'],
        'ownTags' => $ownTags,
        'slots' => array_map(static fn (App\Report\SystemSlot $s): array => [
            'position' => $s->position,
            'kind' => $s->kind->value,
            'alliance_tag' => $s->allianceTag,
            'planet_name' => $s->planetName,
            'player_name' => $s->playerName,
            'status_code' => $s->statusCode,
            'debris' => $s->debris,
        ], $system->slots),
    ]) ?>
</section>
