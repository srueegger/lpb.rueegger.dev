<?php /** @var list<array> $players @var bool $showAlliance */ ?>
<div class="table-wrap">
<table class="table">
    <thead>
    <tr><th>Spieler</th><?php if ($showAlliance): ?><th>Allianz</th><?php endif; ?><th>Status</th><th class="num">Planeten</th><th>Letzter Bericht</th><th>Notiz</th></tr>
    </thead>
    <tbody>
    <?php foreach ($players as $p): ?>
        <tr>
            <td><strong><?= player_link($p['id'], $p['name'], $p['status'], $p['branch'] ?? null) ?></strong></td>
            <?php if ($showAlliance): ?>
                <td><?php if ($p['alliance_id'] !== null): ?><a href="/alliances/<?= e($p['alliance_id']) ?>"><?= e($p['alliance_tag']) ?></a> <?= diplomacy_badge($p['diplomacy']) ?><?php endif; ?></td>
            <?php endif; ?>
            <td><?= status_badge($p['status']) ?></td>
            <td class="num"><?= e($p['planet_count']) ?></td>
            <td><?= $p['last_report_at'] ? age_badge($p['last_report_at']) : '<span class="muted">keiner</span>' ?></td>
            <td class="muted"><?= e(mb_strimwidth((string) $p['note'], 0, 80, '…')) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
