<?php
use App\Report\Section;

$isAdmin = !empty($currentUser['is_admin']);
?>
<p class="breadcrumbs"><a href="/planets/<?= e($report['planet_id']) ?>">Planet <?= e(coords($report)) ?></a>
    <?php if ($report['player_id'] !== null): ?> · <?= player_link($report['player_id'], $report['player_name'], $report['player_status']) ?><?php endif; ?>
    · <?= game_system_link((int) $report['galaxy'], (int) $report['sys_x'], (int) $report['sys_y']) ?></p>
<?= diplomacy_warning($report['diplomacy'], $report['alliance_tag']) ?>
<h1>Spionagebericht <?= e($report['player_name']) ?><?= player_status_suffix($report['player_status']) ?> <span class="coords"><?= e(coords($report)) ?></span></h1>

<section class="card">
    <dl class="facts">
        <div><dt>Stand laut Bericht</dt><dd><?= e(fmt_datetime($report['reported_at'], true)) ?> <?= age_badge($report['reported_at']) ?></dd></div>
        <div><dt>Abwehr</dt><dd><?= e(defense_text($report['defense_percent'] === null ? null : (int) $report['defense_percent'], $report['probes_lost'] === null ? null : (int) $report['probes_lost'], $report['probes_sent'] === null ? null : (int) $report['probes_sent'])) ?></dd></div>
        <div><dt>Spionagetechnik Ziel</dt><dd><?= $report['spy_tech_target'] === null ? '–' : e($report['spy_tech_target']) ?></dd></div>
        <div><dt>Deine Spionagetechnik</dt><dd><?= $myResearch === null ? '<a href="/me">im Profil eintragen</a>' : e($myResearch['research']->espionage) ?></dd></div>
        <div><dt>Hochgeladen</dt><dd><?= e(user_name($report['uploaded_by_display'], $report['uploaded_by_name'])) ?>, <?= e(fmt_datetime($report['uploaded_at'])) ?></dd></div>
        <div><dt>Galaxie</dt><dd><?= e($report['galaxy']) ?></dd></div>
    </dl>
    <div class="intel-tools">
        <?= $view->partial('partials/probes', ['targetSpy' => $report['spy_tech_target'] === null ? null : (int) $report['spy_tech_target']]) ?>
        <a class="button small" href="/tools/combat?planet=<?= e($report['planet_id']) ?>">Kampf schätzen</a>
    </div>
    <?php if ($report['spy_tech_own'] !== null): ?>
        <p class="meta">Im Bericht: Spionagetechnik <?= e($report['spy_tech_own']) ?> der spionierenden Person.</p>
    <?php endif; ?>
</section>

<div class="sections">
<?php foreach ([...Section::reportSections(), Section::Other] as $section): ?>
    <?php
    $state = $sections[$section->value] ?? null;
    $vals = $values[$section->value] ?? [];
    if ($section === Section::Other && $vals === []) {
        continue;
    }
    ?>
    <section class="card section<?= $section === Section::Activity ? ' section-activity' : '' ?>">
        <h2><?= e($section->label()) ?> <span class="state state-<?= e($state ?? 'missing') ?>"><?= e(section_state_label($state)) ?></span></h2>
        <?php if ($section === Section::Activity): ?>
            <p class="hint">Momentaufnahme vom <?= e(fmt_datetime($report['reported_at'])) ?>, kurzlebig.</p>
        <?php endif; ?>
        <?= $view->partial('partials/section_values', ['section' => $section->value, 'state' => $state, 'values' => $vals]) ?>
        <?php if ($section === Section::Resources): ?>
            <?= $view->partial('partials/freighters', ['total' => lootable_total($vals)]) ?>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
</div>

<details class="card">
    <summary>Originaltext des Berichts</summary>
    <pre class="raw"><?= e($report['raw_text']) ?></pre>
</details>

<?php if ($isAdmin): ?>
    <form action="/reports/<?= e($report['id']) ?>/delete" method="post" class="danger-zone" data-confirm="Diesen Bericht endgültig löschen?">
        <?= csrf_field() ?>
        <button class="button danger" type="submit">Bericht löschen</button>
    </form>
<?php endif; ?>
