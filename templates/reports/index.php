<h1>Neueste Berichte <span class="muted">(<?= e($total) ?>)</span></h1>
<section class="card">
    <?= $view->partial('partials/report_table', ['reports' => $reports]) ?>
</section>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'base' => '/reports']) ?>
