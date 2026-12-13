<section class="hero">
    <a class="button primary big" href="/reports/new">Bericht oder System einfügen</a>
</section>

<section class="card">
    <h2>Zuletzt hochgeladen</h2>
    <?= $view->partial('partials/report_table', ['reports' => $reports]) ?>
    <p><a href="/reports">Alle Berichte</a></p>
</section>

<section class="card">
    <h2>Zuletzt eingelesene Systeme</h2>
    <?= $view->partial('partials/system_scan_table', ['systems' => $systems]) ?>
    <p><a href="/systems">Alle Systeme, älteste zuerst</a></p>
</section>

<section class="card">
    <h2>Unvollständige Berichte <span class="muted">(<?= e($incompleteTotal) ?>)</span></h2>
    <?php if ($incomplete === []): ?>
        <p class="empty">Alle Berichte sind vollständig.</p>
    <?php else: ?>
        <p class="hint">Hier fehlen Verteidigung oder Forschung. Mit höherer Spionagetechnik kannst du sie vervollständigen.</p>
        <?= $view->partial('partials/incomplete_table', ['incomplete' => $incomplete]) ?>
        <?php if ($incompleteTotal > count($incomplete)): ?><p><a href="/reports/incomplete">Alle <?= e($incompleteTotal) ?> unvollständigen Berichte</a></p><?php endif; ?>
    <?php endif; ?>
</section>

<section class="legend">
    <strong>Aktualität:</strong>
    <span class="age age-fresh">unter 24 Std.</span>
    <span class="age age-aging">bis 3 Tage</span>
    <span class="age age-stale">älter</span>
</section>
