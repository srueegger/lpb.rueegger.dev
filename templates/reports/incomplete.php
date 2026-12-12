<h1>Unvollständige Berichte <span class="muted">(<?= e($total) ?>)</span></h1>
<p class="hint">Planeten, bei denen im neusten Bericht Verteidigung oder Forschung nicht sichtbar war. Wer eine höhere
    Spionagetechnik hat, kann sie mit wenigen Sonden vervollständigen. Verbündete und NAP-Partner sind ausgeblendet.</p>
<section class="card">
    <?php if ($incomplete === []): ?>
        <p class="empty">Alle Berichte sind vollständig.</p>
    <?php else: ?>
        <?= $view->partial('partials/incomplete_table', ['incomplete' => $incomplete]) ?>
    <?php endif; ?>
</section>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'base' => '/reports/incomplete']) ?>
