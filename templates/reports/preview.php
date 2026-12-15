<?php
use App\Report\Section;
use App\Report\SectionState;

/** @var App\Report\ParsedReport $report */
$player = $inspection['player'];
$planet = $inspection['planet'];
$duplicate = $inspection['duplicate'];
$reportedUtc = App\Service\ReportImporter::utc($report->reportedAt);
$unknown = $report->unknownValues();
?>
<h1>Vorschau</h1>
<?= $player !== null ? diplomacy_warning($player['diplomacy'], $player['alliance_tag']) : '' ?>

<?php if ($duplicate !== null): ?>
    <div class="flash flash-info">
        Dieser Bericht ist schon gespeichert (gleicher Planet, gleiche Zeit).
        <a href="/reports/<?= e($duplicate['id']) ?>">Zum gespeicherten Bericht</a>
    </div>
<?php endif; ?>
<?php if ($report->reportedAt->getTimestamp() > time() + 600): ?>
    <div class="flash flash-warning">Die Zeit im Bericht liegt in der Zukunft. Bitte prüfe, ob du den richtigen Text kopiert hast.</div>
<?php endif; ?>
<?php if ($inspection['older_than_latest']): ?>
    <div class="flash flash-info">Für diesen Planeten gibt es schon einen neueren Bericht. Dieser wird im Verlauf einsortiert.</div>
<?php endif; ?>
<?php if ($inspection['owner_changes']): ?>
    <div class="flash flash-warning">
        Der Planet war bisher <strong><?= e($planet['player_name']) ?><?= player_status_suffix($planet['player_status']) ?></strong> zugeordnet.
        <?php if (!$inspection['older_than_latest']): ?>Mit diesem Bericht wechselt er zu <strong><?= e($report->playerName) ?></strong>.<?php endif; ?>
    </div>
<?php endif; ?>
<?php foreach ($report->warnings as $warning): ?>
    <div class="flash flash-warning"><?= e($warning) ?></div>
<?php endforeach; ?>
<?php if ($unknown !== []): ?>
    <div class="flash flash-warning"><?= count($unknown) ?> Zeile(n) wurden nicht erkannt. Sie werden trotzdem gespeichert und sind unten markiert.</div>
<?php endif; ?>

<section class="card">
    <dl class="facts">
        <div><dt>Spieler</dt><dd><strong><?= e($report->playerName) ?><?= player_status_suffix($player['status'] ?? null, $player['branch'] ?? null) ?></strong>
            <?php if ($player !== null): ?>
                <a href="/players/<?= e($player['id']) ?>">bekannt</a>
            <?php else: ?><span class="tag tag-new">wird neu angelegt</span><?php endif; ?></dd></div>
        <div><dt>Koordinaten</dt><dd class="coords"><?= e("{$report->sysX}:{$report->sysY}:{$report->position}") ?>
            <span class="muted">Galaxie <?= e($galaxy) ?></span>
            <?php if ($planet === null): ?><span class="tag tag-new">Planet wird neu angelegt</span><?php endif; ?></dd></div>
        <div><dt>Stand laut Bericht</dt><dd><?= e($report->reportedAt->format('d.m.Y, H:i:s')) ?> <?= age_badge($reportedUtc) ?></dd></div>
        <div><dt>Abwehr</dt><dd><?= e(defense_text($report->defensePercent, $report->probesLost, $report->probesSent)) ?></dd></div>
        <div><dt>Spionagetechnik Ziel</dt><dd><?= $report->spyTechTarget === null ? '–' : e($report->spyTechTarget) ?>
            <?php if ($report->spyTechOwn !== null): ?><span class="muted small-num">(spionierende Person: <?= e($report->spyTechOwn) ?>)</span><?php endif; ?></dd></div>
    </dl>

    <?php if ($duplicate === null): ?>
    <form action="/reports/save" method="post" class="save-form">
        <?= csrf_field() ?>
        <input type="hidden" name="report" value="<?= e($text) ?>">
        <label for="alliance_tag">Allianz des Spielers (optional)</label>
        <div class="row">
            <input id="alliance_tag" name="alliance_tag" list="alliance-tags" maxlength="20"
                   value="<?= e($player['alliance_tag'] ?? '') ?>" placeholder="Kürzel, z.B. IW">
            <button class="button primary" type="submit">Bericht speichern</button>
            <a class="button" href="/reports/new">Abbrechen</a>
        </div>
        <p class="hint">Die Allianz steht nicht im Bericht. Ist sie leer, bleibt die bisherige Zuordnung bestehen.</p>
        <datalist id="alliance-tags">
            <?php foreach ($allianceTags as $tag): ?><option value="<?= e($tag) ?>"><?php endforeach; ?>
        </datalist>
    </form>
    <?php endif; ?>
</section>

<div class="sections">
<?php foreach ([...Section::reportSections(), Section::Other] as $section): ?>
    <?php
    $state = $report->sectionState($section);
    $values = $report->valuesFor($section);
    if ($section === Section::Other && $values === []) {
        continue;
    }
    ?>
    <section class="card section<?= $section === Section::Activity ? ' section-activity' : '' ?>">
        <h2><?= e($section->label()) ?>
            <span class="state state-<?= e($state?->value ?? 'missing') ?>"><?= e($state === null ? ($section === Section::Other ? 'nicht zugeordnet' : 'fehlt im Bericht') : $state->label()) ?></span>
        </h2>
        <?php if ($section === Section::Activity): ?>
            <p class="hint">Momentaufnahme. Flottenaktivität ist nach kurzer Zeit nicht mehr aussagekräftig.</p>
        <?php endif; ?>
        <?php if ($state === SectionState::Empty): ?>
            <p class="empty">Nichts vorhanden («—»).</p>
        <?php elseif ($state === SectionState::NotVisible): ?>
            <p class="empty">Nicht ausspioniert. Es wird nichts überschrieben.</p>
        <?php endif; ?>
        <?php if ($values !== []): ?>
            <table class="values">
                <?php foreach ($values as $v): ?>
                    <tr class="<?= $v->known ? '' : 'unknown' ?>">
                        <th><?= e($v->key) ?><?php if (!$v->known): ?> <span class="tag tag-warn">nicht erkannt</span><?php endif; ?></th>
                        <td class="num"><?= match ($v->kind) {
                            App\Report\ValueKind::Level => e(level_text($v->raw, $v->number)),
                            App\Report\ValueKind::Amount => e(fmt_number($v->number)),
                            App\Report\ValueKind::None => '–',
                            default => e($v->raw),
                        } ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <?php if ($section === Section::Resources): ?>
            <?= $view->partial('partials/freighters', ['total' => lootable_total($values)]) ?>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
</div>
