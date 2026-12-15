<?php
/** @var list<array> $targets @var int $total @var string $sort @var bool $safeOnly @var App\Service\FreighterCalculator $freighters @var int $lootPercent */
$guard = static function (?array $known, string $what): string {
    if ($known === null) {
        return '<span class="muted" data-tip="In keinem Bericht sichtbar. Mit mehr Sonden spionieren.">unbekannt</span>';
    }
    $age = age_badge($known['at']);
    if ($known['units'] === 0) {
        return '<span class="guard guard-none">keine</span> ' . $age;
    }
    return '<span class="guard guard-some">' . e(fmt_number($known['units'])) . ' ' . e($what) . '</span> ' . $age;
};
$short = static fn (string $ship): string => preg_replace('/^Frachtschiff\s+/u', '', $ship) ?? $ship;
?>
<h1>Inaktive <span class="muted">(<?= e(count($targets)) ?><?= $safeOnly ? ' von ' . e($total) : '' ?> Planeten)</span></h1>

<section class="card">
    <p class="hint">Planeten von inaktiven <abbr class="pstat pstat-inactive tip" data-tip="inaktiv">(i)</abbr> und abgefarmten <abbr class="pstat pstat-farmed tip" data-tip="abgefarmt">(a)</abbr>
        Spielern zum Abholen. Eigene, verbündete und NAP-Allianzen sind ausgenommen. Die Ressourcen stammen aus dem neusten Bericht;
        da die Minen weiterlaufen, liegt meist mehr bereit. Beute mit deinem Anteil von <?= e($lootPercent) ?> %.</p>
    <form method="get" action="/inactive" class="filters">
        <label>Sortieren
            <select name="sort" data-autosubmit>
                <?php foreach (App\Controller\FarmController::SORTS as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $sort === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="check"><input type="checkbox" name="safe" value="1" data-autosubmit<?= $safeOnly ? ' checked' : '' ?>>
            nur ohne Flotte und Verteidigung</label>
        <noscript><button class="button small" type="submit">Anwenden</button></noscript>
    </form>

    <?php if ($targets === []): ?>
        <p class="empty"><?= $safeOnly ? 'Keine inaktiven Planeten ohne Flotte und Verteidigung bekannt.' : 'Noch keine inaktiven Spieler bekannt. Sie werden beim Einlesen von Systemen anhand des (i) erkannt.' ?></p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table farm-table">
            <thead><tr><th>Planet</th><th>Spieler</th><th class="num">Beute</th><th>Frachter</th><th>Flotte</th><th>Verteidigung</th><th>Bericht</th></tr></thead>
            <tbody>
            <?php foreach ($targets as $t):
                $loot = $t['resources'] === null ? null : $freighters->loot((int) $t['resources'], $lootPercent); ?>
                <tr>
                    <td><a class="coords" href="/planets/<?= e($t['planet_id']) ?>"><?= e(coords($t)) ?></a>
                        <div class="small-link"><?= game_system_link((int) $t['galaxy'], (int) $t['sys_x'], (int) $t['sys_y']) ?></div></td>
                    <td><?= player_link($t['player_id'], $t['player_name'], $t['player_status'], $t['player_branch']) ?>
                        <?php if ($t['alliance_id'] !== null): ?><div><a class="muted" href="/alliances/<?= e($t['alliance_id']) ?>"><?= e($t['alliance_tag']) ?></a> <?= diplomacy_badge($t['diplomacy']) ?></div><?php endif; ?></td>
                    <td class="num"><?php if ($loot === null): ?><span class="muted">–</span><?php else: ?>
                        <strong><?= e(fmt_number($loot)) ?></strong><div class="muted small-num">von <?= e(fmt_number($t['resources'])) ?></div><?php endif; ?></td>
                    <td><?php if ($loot !== null && $loot > 0): ?>
                        <?php $n = 0; foreach ($freighters->shipsNeeded((int) $t['resources'], $lootPercent) as $ship => $count): ?>
                            <div><?= $n++ > 0 ? '<span class="muted">oder</span> ' : '' ?><?= e(fmt_number($count)) ?> × <?= e($short($ship)) ?></div>
                        <?php endforeach; ?>
                    <?php endif; ?></td>
                    <td><?= $guard($t['fleet'], 'Schiffe') ?></td>
                    <td><?= $guard($t['defense'], 'Anlagen') ?></td>
                    <td><?php if ($t['report_id'] === null): ?><span class="tag tag-warn">kein Bericht</span>
                        <?php else: ?><a href="/reports/<?= e($t['report_id']) ?>"><?= age_badge($t['reported_at']) ?></a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
