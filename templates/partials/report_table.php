<?php /** @var list<array> $reports */ ?>
<?php if ($reports === []): ?>
    <p class="empty">Noch keine Berichte vorhanden.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead>
    <tr><th>Stand</th><th>Planet</th><th>Spieler</th><th>Allianz</th><th class="num">Abwehr</th><th>Hochgeladen</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($reports as $r): ?>
        <tr>
            <td><?= age_badge($r['reported_at']) ?></td>
            <td><a class="coords" href="/planets/<?= e($r['planet_id']) ?>"><?= e(coords($r)) ?></a></td>
            <td>
                <?php if ($r['player_id'] !== null): ?>
                    <a href="/players/<?= e($r['player_id']) ?>"><?= e($r['player_name']) ?></a>
                <?php else: ?><?= e($r['player_name']) ?><?php endif; ?>
            </td>
            <td><?php if ($r['alliance_id'] !== null): ?><a href="/alliances/<?= e($r['alliance_id']) ?>"><?= e($r['alliance_tag']) ?></a> <?= diplomacy_badge($r['diplomacy']) ?><?php endif; ?></td>
            <td class="num"><?= $r['defense_percent'] === null ? '–' : e($r['defense_percent']) . '%' ?></td>
            <td class="muted"><?= e(user_name($r['uploaded_by_display'], $r['uploaded_by_name'])) ?>, <?= e(fmt_datetime($r['uploaded_at'])) ?></td>
            <td><a href="/reports/<?= e($r['id']) ?>">Details</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
