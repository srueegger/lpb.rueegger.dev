<?php
/** @var array $planet @var array $intel @var string $back */
use App\Report\Section;

$latest = $intel['latest'];
?>
<?php if ($latest === null): ?>
    <p class="empty">Noch kein Spionagebericht für diesen Planeten.</p>
<?php else: ?>
    <p class="meta">Neuster Bericht: <a href="/reports/<?= e($latest['id']) ?>"><?= e(fmt_datetime($latest['reported_at'])) ?></a>
        <?= age_badge($latest['reported_at']) ?>
        · Abwehr <?= e(defense_text($latest['defense_percent'] === null ? null : (int) $latest['defense_percent'], $latest['probes_lost'] === null ? null : (int) $latest['probes_lost'], $latest['probes_sent'] === null ? null : (int) $latest['probes_sent'])) ?>
        · Spionagetechnik Ziel <?= e($latest['spy_tech_target'] ?? '–') ?></p>
    <?php
    $ownSpy = $myResearch['research']->espionage ?? null;
    $targetSpy = $latest['spy_tech_target'];
    ?>
    <div class="intel-tools">
        <?php if ($targetSpy !== null): ?>
            <div class="probes">
                <strong>Sonden für den nächsten Bericht</strong>
                <?php if ($ownSpy === null): ?>
                    <span class="muted">Ziel hat Spionagetechnik <?= e($targetSpy) ?>. <a href="/me">Deine Stufe eintragen</a>, um die Anzahl zu sehen.</span>
                <?php else: ?>
                    <span class="muted">Du <?= e($ownSpy) ?> gegen Ziel <?= e($targetSpy) ?>:</span>
                    <?php foreach (App\Game\SpyCalculator::probesPerSection($ownSpy, (int) $targetSpy) as $sec => $n):
                        $labels = ['buildings' => 'Gebäude', 'fleet' => 'Flotte', 'defense' => 'Verteidigung', 'research' => 'Forschung']; ?>
                        <span class="probe"><span class="probe-n"><?= e(fmt_number($n)) ?></span> <?= e($labels[$sec]) ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <a class="button small" href="/tools/combat?planet=<?= e($planet['id']) ?>">Kampf schätzen</a>
    </div>
    <div class="sections">
        <?php foreach (Section::reportSections() as $section): ?>
            <?php $s = $intel['sections'][$section->value]; ?>
            <section class="section<?= $section === Section::Activity ? ' section-activity' : '' ?><?= $s['from_older'] ? ' from-older' : '' ?>">
                <h3><?= e($section->label()) ?>
                    <?php if ($s['report'] !== null): ?>
                        <?= age_badge($s['report']['reported_at'], $section === Section::Activity ? 'Momentaufnahme ' : '') ?>
                    <?php endif; ?>
                </h3>
                <?php if ($s['from_older']): ?>
                    <p class="older-note">Im neusten Bericht nicht sichtbar. Letzter bekannter Stand vom
                        <a href="/reports/<?= e($s['report']['id']) ?>"><?= e(fmt_datetime($s['report']['reported_at'])) ?></a>.</p>
                <?php endif; ?>
                <?php if ($section === Section::Activity && $s['report'] !== null): ?>
                    <p class="hint">Kurzlebig, nur für den Zeitpunkt des Berichts gültig.</p>
                <?php endif; ?>
                <?= $view->partial('partials/section_values', [
                    'section' => $section->value,
                    'state' => $s['report'] === null ? ($s['state'] === 'not_visible' ? 'not_visible' : null) : $s['state'],
                    'values' => $s['values'],
                ]) ?>
                <?php if ($section === Section::Resources): ?>
                    <?= $view->partial('partials/freighters', ['total' => lootable_total($s['values'])]) ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <details class="history">
        <summary>Verlauf (<?= count($intel['history']) ?> Bericht<?= count($intel['history']) === 1 ? '' : 'e' ?>)</summary>
        <ul class="plain">
            <?php foreach ($intel['history'] as $h): ?>
                <li><a href="/reports/<?= e($h['id']) ?>"><?= e(fmt_datetime($h['reported_at'])) ?></a> <?= age_badge($h['reported_at']) ?>
                    <span class="muted">von <?= e(user_name($h['uploaded_by_display'], $h['uploaded_by_name'])) ?>
                    <?php if ($h['player_name'] !== $planet['player_name']): ?> · damals <?= e($h['player_name']) ?><?php endif; ?></span></li>
            <?php endforeach; ?>
        </ul>
    </details>
<?php endif; ?>

<details class="edit">
    <summary>Name und Notiz bearbeiten</summary>
    <form action="/planets/<?= e($planet['id']) ?>" method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <label>Name <input name="name" maxlength="100" value="<?= e($planet['name'] ?? '') ?>"></label>
        <label>Notiz <textarea name="note" rows="2" placeholder="z.B. Raidkolonie"><?= e($planet['note'] ?? '') ?></textarea></label>
        <button class="button" type="submit">Speichern</button>
    </form>
    <?= changed_by($planet['updated_at'], $planet['updated_by_display'], $planet['updated_by_name']) ?>
</details>
