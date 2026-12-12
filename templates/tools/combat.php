<?php
/** @var App\Game\UnitCatalog $units @var App\Game\Research $defenderResearch @var App\Game\Research $ownResearch */
use App\Game\Research;

$winnerText = [
    'attacker' => 'Du gewinnst voraussichtlich.',
    'defender' => 'Du verlierst voraussichtlich.',
    'draw' => 'Voraussichtlich unentschieden: Nach 6 Runden stehen auf beiden Seiten noch Einheiten.',
];
?>
<h1>Kampf schätzen<?php if ($planet !== null): ?> <span class="coords"><?= e(coords($planet)) ?></span><?php endif; ?></h1>
<?php if ($planet !== null): ?>
    <?= diplomacy_warning($planet['diplomacy'], $planet['alliance_tag']) ?>
    <p class="breadcrumbs"><a href="/planets/<?= e($planet['id']) ?>">Planet <?= e(coords($planet)) ?></a>
        <?php if ($planet['player_id'] !== null): ?> · <?= player_link($planet['player_id'], $planet['player_name'], $planet['player_status']) ?><?php endif; ?></p>
<?php endif; ?>
<?php if (!$hasResearch): ?>
    <div class="flash flash-warning">Für dich wird mit Forschung 0 gerechnet. <a href="/me">Trag deine Forschung ein</a>.</div>
<?php endif; ?>
<?php foreach ($notes as $note): ?>
    <div class="flash flash-info"><?= e($note) ?></div>
<?php endforeach; ?>
<?php if ($unknownUnits !== []): ?>
    <div class="flash flash-warning">Nicht berücksichtigt, weil unbekannt: <?= e(implode(', ', $unknownUnits)) ?></div>
<?php endif; ?>

<?php if ($result !== null):
    $lostOwn = array_sum(array_column($result['attacker'], 'lost'));
    $canCarry = $loot === null ? null : min($loot, $result['cargo_capacity']); ?>
    <section class="card result result-<?= e($result['winner']) ?>">
        <h2><?= e($winnerText[$result['winner']]) ?></h2>
        <p class="meta"><?= count($result['rounds']) ?> Runde(n) · eigene Verluste: <?= e(fmt_number($lostOwn)) ?> Schiff(e)
            <?php if ($loot !== null && $result['winner'] === 'attacker'): ?>
                · Beute <?= e(fmt_number($loot)) ?>, Laderaum der überlebenden Schiffe <?= e(fmt_number($result['cargo_capacity'])) ?>
                <?php if ($canCarry < $loot): ?><span class="tag tag-warn">reicht nicht</span><?php endif; ?>
            <?php endif; ?></p>
        <div class="result-grid">
            <div>
                <h3>Deine Flotte</h3>
                <table class="values">
                    <?php foreach ($result['attacker'] as $key => $r): ?>
                        <tr><th><?= e($units->get($key)?->name) ?></th>
                            <td><?= e(fmt_number($r['start'])) ?></td>
                            <td class="<?= $r['lost'] > 0 ? 'loss' : 'muted' ?>">−<?= e(fmt_number($r['lost'])) ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <div>
                <h3>Ziel</h3>
                <?php if ($result['defender'] === []): ?>
                    <p class="empty">Keine Flotte und keine Verteidigung.</p>
                <?php else: ?>
                <table class="values">
                    <?php foreach ($result['defender'] as $key => $r): ?>
                        <tr><th><?= e($units->get($key)?->name) ?></th>
                            <td><?= e(fmt_number($r['start'])) ?></td>
                            <td class="<?= $r['lost'] > 0 ? 'gain' : 'muted' ?>">−<?= e(fmt_number($r['lost'])) ?>
                                <?php if ($r['repaired'] > 0): ?><span class="muted">(<?= e(fmt_number($r['repaired'])) ?> repariert)</span><?php endif; ?></td></tr>
                    <?php endforeach; ?>
                </table>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($result['rounds'] !== []): ?>
        <details class="history">
            <summary>Runden im Detail</summary>
            <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Runde</th><th class="num">Dein Schaden</th><th class="num">davon Struktur</th><th class="num">Schaden Ziel</th><th class="num">davon Struktur</th><th class="num">Einheiten übrig</th></tr></thead>
                <tbody>
                <?php foreach ($result['rounds'] as $i => $round): ?>
                    <tr><td><?= $i + 1 ?></td>
                        <td class="num"><?= e(fmt_number($round['attacker_damage'])) ?></td>
                        <td class="num"><?= e(fmt_number($round['attacker_hull'])) ?></td>
                        <td class="num"><?= e(fmt_number($round['defender_damage'])) ?></td>
                        <td class="num"><?= e(fmt_number($round['defender_hull'])) ?></td>
                        <td class="num"><?= e(fmt_number($round['attacker_left'])) ?> : <?= e(fmt_number($round['defender_left'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </details>
        <?php endif; ?>
        <p class="hint">Schätzung nach den Regeln im Wiki. Das Spiel würfelt zusätzlich, rechne mit etwas Reserve.</p>
    </section>
<?php endif; ?>

<form method="get" action="/tools/combat" class="combat-form">
    <input type="hidden" name="run" value="1">
    <input type="hidden" name="target_form" value="1">
    <?php if ($planet !== null): ?><input type="hidden" name="planet" value="<?= e($planet['id']) ?>"><?php endif; ?>
    <div class="combat-columns">
        <section class="card">
            <h2>Deine Flotte</h2>
            <p class="hint">Deine Forschung: Waffensysteme <?= e($ownResearch->weapons) ?>, Schildsysteme <?= e($ownResearch->shields) ?>, Materialforschung <?= e($ownResearch->armor) ?>. <a href="/me">Ändern</a></p>
            <div class="count-grid">
                <?php foreach ($units->attackShips() as $u): ?>
                    <label><?= e($u->name) ?>
                        <input type="number" min="0" name="a_<?= e($u->key) ?>" inputmode="numeric" value="<?= $attacker[$u->key] > 0 ? e($attacker[$u->key]) : '' ?>" placeholder="0">
                    </label>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="card">
            <h2>Ziel</h2>
            <p class="hint"><?= $planet !== null ? 'Aus dem letzten bekannten Bericht übernommen. Du kannst die Werte anpassen.' : 'Flotte und Verteidigung des Ziels eintragen.' ?></p>
            <div class="count-grid">
                <?php foreach ([...$units->ships(), ...$units->defenses()] as $u): ?>
                    <label><?= e($u->name) ?>
                        <input type="number" min="0" name="d_<?= e($u->key) ?>" inputmode="numeric" value="<?= ($defender[$u->key] ?? 0) > 0 ? e($defender[$u->key]) : '' ?>" placeholder="0">
                    </label>
                <?php endforeach; ?>
            </div>
            <h3>Forschung des Ziels</h3>
            <div class="count-grid">
                <?php foreach (['weapons', 'shields', 'armor'] as $field): ?>
                    <label><?= e(Research::FIELDS[$field]) ?>
                        <input type="number" min="0" max="<?= Research::MAX_LEVEL ?>" name="dr_<?= e($field) ?>" value="<?= e($defenderResearch->toArray()[$field]) ?>">
                    </label>
                <?php endforeach; ?>
                <label>Beute (Ressourcen)
                    <input type="number" min="0" name="loot" value="<?= $loot === null ? '' : e($loot) ?>" placeholder="optional">
                </label>
            </div>
        </section>
    </div>
    <button class="button primary big" type="submit">Kampf schätzen</button>
</form>
