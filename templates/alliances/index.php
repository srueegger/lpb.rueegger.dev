<h1>Allianzen</h1>
<section class="card">
<?php if ($alliances === []): ?>
    <p class="empty">Noch keine Allianzen erfasst. Allianzen entstehen, wenn du beim Speichern eines Berichts oder auf einer Spielerseite ein Kürzel einträgst.</p>
<?php else: ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Kürzel</th><th>Diplomatie</th><th>Name</th><th class="num">Spieler</th><th class="num">Planeten</th><th>Notiz</th></tr></thead>
        <tbody>
        <?php foreach ($alliances as $a): ?>
            <tr>
                <td><a href="/alliances/<?= e($a['id']) ?>"><strong><?= e($a['tag']) ?></strong></a></td>
                <td><?= diplomacy_badge($a['diplomacy']) ?: '<span class="muted">neutral</span>' ?></td>
                <td><?= e($a['name'] ?? '') ?></td>
                <td class="num"><?= e($a['player_count']) ?></td>
                <td class="num"><?= e($a['planet_count']) ?></td>
                <td class="muted"><?= e(mb_strimwidth((string) $a['note'], 0, 80, '…')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
</section>
