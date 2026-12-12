<?php
/** @var ?int $targetSpy spy tech of the target (from the report) */
$ownSpy = $myResearch['research']->espionage ?? null;
$labels = ['buildings' => 'Gebäude', 'fleet' => 'Flotte', 'defense' => 'Verteidigung', 'research' => 'Forschung'];
if ($targetSpy === null) {
    return;
}
?>
<div class="probes">
    <strong>Sonden für den nächsten Bericht</strong>
    <?php if ($ownSpy === null): ?>
        <span class="muted">Ziel hat Spionagetechnik <?= e($targetSpy) ?>. <a href="/me">Deine Stufe eintragen</a>, um die Anzahl zu sehen.</span>
    <?php else: ?>
        <span class="muted">Du <?= e($ownSpy) ?> gegen Ziel <?= e($targetSpy) ?>:</span>
        <?php foreach (App\Game\SpyCalculator::probesPerSection($ownSpy, $targetSpy) as $sec => $n): ?>
            <span class="probe"><span class="probe-n"><?= e(fmt_number($n)) ?></span> <?= e($labels[$sec]) ?></span>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
