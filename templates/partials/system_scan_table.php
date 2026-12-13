<?php /** @var list<array> $systems */ ?>
<?php if ($systems === []): ?>
    <p class="empty">Noch keine Systeme eingelesen.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead>
    <tr><th>Stand</th><th>System</th><th>Inhalt</th><th>Eingefügt</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($systems as $s):
        $key = $s['sys_x'] . ':' . $s['sys_y'];
        $parts = [];
        $players = (int) $s['player_count'];
        $free = (int) $s['free_count'];
        $parts[] = (int) ($s['manual'] ?? 0) === 1 ? 'leer, von Hand bestätigt'
            : ($players === 0 ? 'keine Spieler' : ($players === 1 ? '1 Spieler' : $players . ' Spieler'));
        if ($free > 0) {
            $parts[] = $free . ' kolonisierbar';
        } ?>
        <tr>
            <td><?= age_badge($s['scanned_at']) ?></td>
            <td><a class="coords" href="/map?<?= e(http_build_query(['g' => $s['galaxy'], 'system' => $key])) ?>"><?= e($key) ?></a></td>
            <td><?= e(implode(', ', $parts)) ?>
                <?php if ((int) $s['npc_count'] > 0): ?><span class="tag tag-npc">Marauder</span><?php endif; ?>
                <?php if ((int) $s['anomaly_count'] > 0): ?><span class="tag tag-anomaly">Anomalie</span><?php endif; ?></td>
            <td class="muted"><?= e(user_name($s['uploaded_by_display'], $s['uploaded_by_name'])) ?>, <?= e(fmt_datetime($s['uploaded_at'])) ?></td>
            <td><?= game_system_link((int) $s['galaxy'], (int) $s['sys_x'], (int) $s['sys_y']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
