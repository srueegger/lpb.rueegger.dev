<?php $isAdmin = !empty($currentUser['is_admin']); ?>
<?= diplomacy_warning($planet['diplomacy'], $planet['alliance_tag']) ?>
<h1>Planet <span class="coords"><?= e(coords($planet)) ?></span> <?= $planet['name'] ? e($planet['name']) : '' ?></h1>
<section class="card">
    <dl class="facts">
        <div><dt>Galaxie</dt><dd><?= e($planet['galaxy']) ?></dd></div>
        <div><dt>System</dt><dd><a href="/map?g=<?= e($planet['galaxy']) ?>&amp;system=<?= e(rawurlencode($planet['sys_x'] . ':' . $planet['sys_y'])) ?>"><?= e($planet['sys_x'] . ':' . $planet['sys_y']) ?></a>
            · <?= game_system_link((int) $planet['galaxy'], (int) $planet['sys_x'], (int) $planet['sys_y']) ?></dd></div>
        <div><dt>Spieler</dt><dd><?php if ($planet['player_id'] !== null): ?><?= player_link($planet['player_id'], $planet['player_name'], $planet['player_status'], $planet['player_branch']) ?> <?= status_badge($planet['player_status']) ?><?php else: ?>unbekannt<?php endif; ?></dd></div>
        <div><dt>Allianz</dt><dd><?php if ($planet['alliance_id'] !== null): ?><a href="/alliances/<?= e($planet['alliance_id']) ?>"><?= e($planet['alliance_tag']) ?></a> <?= diplomacy_badge($planet['diplomacy']) ?><?php else: ?>–<?php endif; ?></dd></div>
    </dl>
    <?php if ($planet['note']): ?><p class="note"><?= nl2br(e($planet['note'])) ?></p><?php endif; ?>
</section>
<section class="card planet" id="planet-<?= e($planet['id']) ?>">
    <?= $view->partial('partials/planet_intel', ['planet' => $planet, 'intel' => $intel, 'back' => '/planets/' . $planet['id']]) ?>
</section>
<?php if ($isAdmin): ?>
    <form action="/planets/<?= e($planet['id']) ?>/delete" method="post" class="danger-zone"
          data-confirm="Planet <?= e(coords($planet)) ?> und alle seine Berichte endgültig löschen?">
        <?= csrf_field() ?>
        <button class="button danger" type="submit">Planet löschen</button>
    </form>
<?php endif; ?>
