<section class="hero">
    <a class="button primary big" href="/reports/new">Spionagebericht einfügen</a>
</section>

<section class="card">
    <h2>Zuletzt hochgeladen</h2>
    <?= $view->partial('partials/report_table', ['reports' => $reports]) ?>
    <p><a href="/reports">Alle Berichte</a></p>
</section>

<section class="legend">
    <strong>Aktualität:</strong>
    <span class="age age-fresh">unter 24 Std.</span>
    <span class="age age-aging">bis 3 Tage</span>
    <span class="age age-stale">älter</span>
</section>
