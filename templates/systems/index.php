<?php
/**
 * @var list<array> $systems @var int $total @var int $page @var int $pages @var int $galaxy
 * @var array<string, array> $sectors @var ?array $openSector @var int $coveredTotal @var int $allSystems
 */
$label = static fn (array $sec): string => sprintf('%02d–%02d : %02d–%02d', $sec['xs'][0], end($sec['xs']), $sec['ys'][0], end($sec['ys']));
?>
<h1>Systeme</h1>

<section class="card">
    <h2>Abdeckung <span class="muted"><?= e(fmt_number($coveredTotal)) ?> von <?= e(fmt_number($allSystems)) ?> Systemen eingelesen</span></h2>
    <p class="hint">Jedes Feld ist ein Sektor aus 10 × 10 Systemen (X nach rechts, Y nach unten). Die Zahl sagt, wie viel Prozent davon
        eingelesen sind. Klick auf einen Sektor zeigt die fehlenden Systeme.</p>
    <div class="coverage" role="list">
        <span class="cov-corner" aria-hidden="true"></span>
        <?php foreach (range(0, 9) as $sx): ?><span class="cov-axis"><?= e(sprintf('%02d', max(1, $sx * 10))) ?></span><?php endforeach; ?>
        <?php foreach (range(0, 9) as $sy): ?>
            <span class="cov-axis cov-axis-y"><?= e(sprintf('%02d', max(1, $sy * 10))) ?></span>
            <?php foreach (range(0, 9) as $sx):
                $sec = $sectors["{$sx}:{$sy}"];
                $pct = (int) floor(100 * $sec['done'] / $sec['size']);
                $isOpen = $openSector !== null && $openSector['sx'] === $sx && $openSector['sy'] === $sy; ?>
                <a role="listitem" href="/systems?sector=<?= e("{$sx}:{$sy}") ?>#sektor"
                   class="cov-cell cov-<?= e((int) floor($pct / 10)) ?><?= $isOpen ? ' is-open' : '' ?>"
                   data-tip="Sektor <?= e($label($sec)) ?>: <?= e($sec['done']) ?> von <?= e($sec['size']) ?> eingelesen"><?= e($pct) ?></a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>

    <?php if ($openSector !== null): ?>
        <div class="cov-detail" id="sektor">
            <h3>Sektor <span class="coords"><?= e($label($openSector)) ?></span>
                <span class="muted"><?= e(count($openSector['missing'])) ?> fehlen</span></h3>
            <?php if ($openSector['missing'] === []): ?>
                <p class="empty">Alle Systeme in diesem Sektor sind eingelesen.</p>
            <?php else: ?>
                <p class="hint">Gestrichelte Felder fehlen noch: Klick öffnet das System im Spiel, dort die ganze Seite kopieren und unter
                    «Einfügen» einfügen. Gefüllte Felder sind eingelesen und öffnen die Karte.</p>
                <?php $missingKeys = array_flip(array_map(static fn (array $m): string => $m[0] . ':' . $m[1], $openSector['missing'])); ?>
                <div class="cov-sector" data-cols="<?= count($openSector['xs']) ?>">
                    <span class="cov-axis" aria-hidden="true"></span>
                    <?php foreach ($openSector['xs'] as $x): ?><span class="cov-axis"><?= e(sprintf('%02d', $x)) ?></span><?php endforeach; ?>
                    <?php foreach ($openSector['ys'] as $y): ?>
                        <span class="cov-axis cov-axis-y"><?= e(sprintf('%02d', $y)) ?></span>
                        <?php foreach ($openSector['xs'] as $x):
                            $key = sprintf('%02d:%02d', $x, $y); ?>
                            <?php if (isset($missingKeys["{$x}:{$y}"])): ?>
                                <a class="sys-cell is-missing" href="<?= e(game_system_url($galaxy, $x, $y)) ?>" target="_blank" rel="noopener noreferrer" data-tip="<?= e($key) ?> fehlt, im Spiel öffnen"><?= e($key) ?></a>
                            <?php else: ?>
                                <a class="sys-cell is-done" href="/map?<?= e(http_build_query(['g' => $galaxy, 'system' => "{$x}:{$y}"])) ?>" data-tip="<?= e($key) ?> eingelesen, auf der Karte öffnen"><?= e($key) ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Eingelesen <span class="muted">(<?= e($total) ?>, älteste zuerst)</span></h2>
    <p class="hint">Jedes System mit seinem neusten Stand. Oben stehen die Systeme, die am dringendsten wieder eingelesen werden sollten.</p>
    <?= $view->partial('partials/system_scan_table', ['systems' => $systems]) ?>
</section>
<?= $view->partial('partials/pagination', [
    'page' => $page, 'pages' => $pages, 'base' => '/systems', 'prevLabel' => 'Ältere', 'nextLabel' => 'Neuere',
]) ?>
