<h1>Suche: <?= e($query) ?></h1>

<?php foreach ($coordinateResults as $result): ?>
    <section class="card">
        <h2><?= e($result['label']) ?></h2>
        <?php foreach ($result['anomalies'] as $an): ?>
            <p class="anomaly-line"><span class="tag tag-anomaly"><?= e($an['type']) ?></span> <span class="coords"><?= e(anomaly_coords($an)) ?></span> <?= expiry_badge($an['valid_until']) ?>
                <?= $an['note'] ? e($an['note']) : '' ?></p>
        <?php endforeach; ?>
        <?php if ($result['planets'] === []): ?>
            <p class="empty">Keine Planeten bekannt.</p>
        <?php else: ?>
            <?= $view->partial('partials/planet_table', ['planets' => $result['planets'], 'showPlayer' => true]) ?>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php if ($coordinateResults === []): ?>
    <section class="card">
        <h2>Spieler</h2>
        <?php if ($players === []): ?>
            <p class="empty">Keine Spieler gefunden.</p>
        <?php else: ?>
            <?= $view->partial('partials/player_table', ['players' => $players, 'showAlliance' => true]) ?>
        <?php endif; ?>
    </section>
    <section class="card">
        <h2>Allianzen</h2>
        <?php if ($alliances === []): ?>
            <p class="empty">Keine Allianzen gefunden.</p>
        <?php else: ?>
            <ul class="plain">
                <?php foreach ($alliances as $a): ?>
                    <li><a href="/alliances/<?= e($a['id']) ?>"><strong><?= e($a['tag']) ?></strong></a> <?= diplomacy_badge($a['diplomacy']) ?>
                        <?= $a['name'] ? e($a['name']) : '' ?> <span class="muted">(<?= e($a['player_count']) ?> Spieler)</span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
