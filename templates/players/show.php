<?php
use App\Repository\PlayerRepository;

$isAdmin = !empty($currentUser['is_admin']);
?>
<?= diplomacy_warning($player['diplomacy'], $player['alliance_tag']) ?>
<h1><?= e($player['name']) ?><?= player_status_suffix($player['status'], $player['branch']) ?> <?= status_badge($player['status']) ?>
    <?php if ($player['alliance_id'] !== null): ?>
        <a class="tag tag-alliance" href="/alliances/<?= e($player['alliance_id']) ?>"><?= e($player['alliance_tag']) ?></a> <?= diplomacy_badge($player['diplomacy']) ?>
    <?php endif; ?>
</h1>

<section class="card">
    <?php if ($player['note']): ?><p class="note"><?= nl2br(e($player['note'])) ?></p><?php endif; ?>
    <p class="meta"><?= e($player['planet_count']) ?> Planet(en) bekannt · letzter Bericht
        <?= $player['last_report_at'] ? age_badge($player['last_report_at']) : 'keiner' ?></p>
    <?= changed_by($player['updated_at'], $player['updated_by_display'], $player['updated_by_name']) ?>
    <details class="edit">
        <summary>Status, Allianz und Notiz bearbeiten</summary>
        <form action="/players/<?= e($player['id']) ?>" method="post" class="stack">
            <?= csrf_field() ?>
            <label>Status
                <select name="status">
                    <option value="">unbekannt</option>
                    <?php foreach (PlayerRepository::STATUSES as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $player['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Allianz (Kürzel)
                <input name="alliance_tag" list="alliance-tags" maxlength="20" value="<?= e($player['alliance_tag'] ?? '') ?>">
            </label>
            <datalist id="alliance-tags"><?php foreach ($allianceTags as $tag): ?><option value="<?= e($tag) ?>"><?php endforeach; ?></datalist>
            <label>Notiz <textarea name="note" rows="3"><?= e($player['note'] ?? '') ?></textarea></label>
            <button class="button primary" type="submit">Speichern</button>
        </form>
    </details>
</section>

<div class="planet-list-head">
    <h2>Planeten</h2>
    <?php if ($planets !== []): ?>
        <div class="planet-list-tools">
            <button type="button" class="button small" data-copy="<?= e(implode("\n", array_map(static fn (array $p): string => coords($p), $planets))) ?>">Alle Koordinaten kopieren</button>
            <button type="button" class="button small" data-expand-all="planet-list" aria-pressed="false">Alle aufklappen</button>
        </div>
    <?php endif; ?>
</div>
<?php if ($planets === []): ?>
    <p class="empty">Keine Planeten bekannt.</p>
<?php else: ?>
    <div class="planet-list" id="planet-list">
    <?php foreach ($planets as $pl):
        $info = $intel[(int) $pl['id']];
        $latest = $info['latest'];
        $res = $info['sections']['resources'] ?? null;
        $loot = $res !== null && $res['report'] !== null ? lootable_total($res['values']) : null; ?>
        <details class="planet-row" id="planet-<?= e($pl['id']) ?>">
            <summary>
                <span class="planet-row-coords coords"><?= e(coords($pl)) ?></span>
                <button type="button" class="copy-btn" data-copy="<?= e(coords($pl)) ?>" data-tip="Koordinaten kopieren" aria-label="Koordinaten <?= e(coords($pl)) ?> kopieren">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg>
                </button>
                <span class="planet-row-name"><?= $pl['name'] ? e($pl['name']) : '<span class="muted">ohne Namen</span>' ?>
                    <?php if ($pl['note']): ?><span class="note-inline"><?= e($pl['note']) ?></span><?php endif; ?></span>
                <span class="planet-row-report"><?= $latest === null ? '<span class="muted">kein Bericht</span>' : age_badge($latest['reported_at']) ?></span>
                <span class="planet-row-loot num"><?= $loot === null ? '' : e(fmt_number($loot)) . ' <span class="muted">Res.</span>' ?></span>
                <span class="planet-row-links"><a href="/planets/<?= e($pl['id']) ?>">Planet</a> <?= game_system_link((int) $pl['galaxy'], (int) $pl['sys_x'], (int) $pl['sys_y'], 'Im Spiel') ?></span>
            </summary>
            <div class="planet-row-body">
                <?= $view->partial('partials/planet_intel', [
                    'planet' => $pl,
                    'intel' => $info,
                    'back' => '/players/' . $player['id'],
                ]) ?>
            </div>
        </details>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($isAdmin): ?>
    <form action="/players/<?= e($player['id']) ?>/delete" method="post" class="danger-zone"
          data-confirm="Spieler <?= e($player['name']) ?> löschen? Planeten und Berichte bleiben ohne Besitzer erhalten.">
        <?= csrf_field() ?>
        <button class="button danger" type="submit">Spieler löschen</button>
    </form>
<?php endif; ?>
