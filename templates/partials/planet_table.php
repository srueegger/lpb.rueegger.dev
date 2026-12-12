<?php /** @var list<array> $planets @var bool $showPlayer */ ?>
<div class="table-wrap">
<table class="table">
    <thead>
    <tr><th>Koordinaten</th><?php if ($showPlayer): ?><th>Spieler</th><th>Allianz</th><?php endif; ?><th>Name / Notiz</th><th>Letzter Bericht</th></tr>
    </thead>
    <tbody>
    <?php foreach ($planets as $pl): ?>
        <tr>
            <td><a class="coords" href="/planets/<?= e($pl['id']) ?>"><?= e(coords($pl)) ?></a></td>
            <?php if ($showPlayer): ?>
                <td><?php if ($pl['player_id'] !== null): ?><a href="/players/<?= e($pl['player_id']) ?>"><?= e($pl['player_name']) ?></a> <?= status_badge($pl['player_status']) ?><?php else: ?><span class="muted">unbekannt</span><?php endif; ?></td>
                <td><?php if ($pl['alliance_id'] !== null): ?><a href="/alliances/<?= e($pl['alliance_id']) ?>"><?= e($pl['alliance_tag']) ?></a> <?= diplomacy_badge($pl['diplomacy']) ?><?php endif; ?></td>
            <?php endif; ?>
            <td><?= e($pl['name'] ?? '') ?><?php if ($pl['note']): ?> <span class="note-inline"><?= e($pl['note']) ?></span><?php endif; ?></td>
            <td><?= $pl['last_report_at'] ? age_badge($pl['last_report_at']) : '<span class="muted">keiner</span>' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
