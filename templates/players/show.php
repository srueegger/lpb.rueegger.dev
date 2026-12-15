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

<h2>Planeten</h2>
<?php if ($planets === []): ?>
    <p class="empty">Keine Planeten bekannt.</p>
<?php endif; ?>
<?php foreach ($planets as $pl): ?>
    <section class="card planet" id="planet-<?= e($pl['id']) ?>">
        <h3 class="planet-title"><a class="coords" href="/planets/<?= e($pl['id']) ?>"><?= e(coords($pl)) ?></a>
            <?= $pl['name'] ? e($pl['name']) : '' ?>
            <?php if ($pl['note']): ?><span class="note-inline"><?= e($pl['note']) ?></span><?php endif; ?>
            <span class="planet-title-link"><?= game_system_link((int) $pl['galaxy'], (int) $pl['sys_x'], (int) $pl['sys_y']) ?></span>
        </h3>
        <?= $view->partial('partials/planet_intel', [
            'planet' => $pl,
            'intel' => $intel[(int) $pl['id']],
            'back' => '/players/' . $player['id'],
        ]) ?>
    </section>
<?php endforeach; ?>

<?php if ($isAdmin): ?>
    <form action="/players/<?= e($player['id']) ?>/delete" method="post" class="danger-zone"
          data-confirm="Spieler <?= e($player['name']) ?> löschen? Planeten und Berichte bleiben ohne Besitzer erhalten.">
        <?= csrf_field() ?>
        <button class="button danger" type="submit">Spieler löschen</button>
    </form>
<?php endif; ?>
