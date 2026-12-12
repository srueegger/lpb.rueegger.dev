<?php
/** @var list<array> $incomplete */
use App\Game\SpyCalculator;

$ownSpy = $myResearch['research']->espionage ?? null;
$sections = [
    'defense' => ['label' => 'Verteidigung', 'delta' => SpyCalculator::THRESHOLDS['defense']],
    'research' => ['label' => 'Forschung', 'delta' => SpyCalculator::THRESHOLDS['research']],
];
?>
<div class="table-wrap">
<table class="table incomplete-table">
    <thead>
    <tr>
        <th>Planet</th><th>Spieler</th><th>Fehlt</th>
        <th>Ziel-Spionage&shy;technik</th>
        <th><?= $ownSpy === null ? 'Sonden für dich' : 'Sonden für dich (Stufe ' . e($ownSpy) . ')' ?></th>
        <th>Neuster Bericht</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($incomplete as $row):
        $target = $row['spy_tech_target'] === null ? null : (int) $row['spy_tech_target'];
        $missing = array_filter($sections, static fn (string $key): bool => ($row[$key . '_state'] ?? null) !== 'visible' && ($row[$key . '_state'] ?? null) !== 'empty', ARRAY_FILTER_USE_KEY);
        ?>
        <tr>
            <td><a class="coords" href="/planets/<?= e($row['planet_id']) ?>"><?= e(coords($row)) ?></a></td>
            <td>
                <?php if ($row['player_id'] !== null): ?><a href="/players/<?= e($row['player_id']) ?>"><?= e($row['player_name']) ?></a><?php else: ?><?= e($row['player_name']) ?><?php endif; ?>
                <?php if ($row['alliance_id'] !== null): ?> <a class="muted" href="/alliances/<?= e($row['alliance_id']) ?>"><?= e($row['alliance_tag']) ?></a> <?= diplomacy_badge($row['diplomacy']) ?><?php endif; ?>
            </td>
            <td class="missing">
                <?php foreach ($missing as $key => $meta): $known = $row[$key . '_known_at']; ?>
                    <div><span class="tag tag-warn"><?= e($meta['label']) ?></span>
                        <span class="muted small-num"><?= $known === null ? 'nie gesehen' : 'zuletzt ' . age_badge($known) ?></span></div>
                <?php endforeach; ?>
            </td>
            <td>
                <?php if ($target === null): ?>
                    <span class="muted">unbekannt</span>
                <?php else: ?>
                    <strong><?= e($target) ?></strong>
                    <div class="muted small-num">
                        <?php foreach ($missing as $key => $meta): ?>
                            <?= e($meta['label']) ?> mit 1 Sonde ab Stufe <?= e($target + $meta['delta']) ?><br>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($target === null): ?>
                    <span class="muted">–</span>
                <?php elseif ($ownSpy === null): ?>
                    <a href="/me">Spionagetechnik eintragen</a>
                <?php else: ?>
                    <?php foreach ($missing as $key => $meta): $n = SpyCalculator::probesNeeded($ownSpy, $target, $meta['delta']); ?>
                        <div><span class="probe-n<?= $n <= 64 ? ' is-easy' : '' ?>"><?= e(fmt_number($n)) ?></span> <span class="muted"><?= e($meta['label']) ?></span></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </td>
            <td><a href="/reports/<?= e($row['id']) ?>"><?= age_badge($row['reported_at']) ?></a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
