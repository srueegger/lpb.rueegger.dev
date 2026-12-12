<?php
/** @var App\Service\FreighterCalculator $freighters @var int $total @var int $lootPercent */
if ($total <= 0) {
    return;
}
?>
<div class="freighters" data-total="<?= e($total) ?>">
    <div class="freighters-head">
        <strong>Frachter für die Beute</strong>
        <label>Anteil <input type="number" class="loot-percent" min="1" max="100" step="1" value="<?= e($lootPercent) ?>"> %</label>
    </div>
    <p class="meta">Ressourcen total <?= e(fmt_number($total)) ?> · Beute <span class="loot-amount"><?= e(fmt_number($freighters->loot($total, $lootPercent))) ?></span></p>
    <ul class="plain freighter-list">
        <?php foreach ($freighters->shipsNeeded($total, $lootPercent) as $name => $count): ?>
            <li data-capacity="<?= e($freighters->capacities[$name]) ?>"><span class="ship-count"><?= e(fmt_number($count)) ?></span> × <?= e($name) ?>
                <span class="muted">(<?= e(fmt_number($freighters->capacities[$name])) ?>)</span></li>
        <?php endforeach; ?>
    </ul>
</div>
