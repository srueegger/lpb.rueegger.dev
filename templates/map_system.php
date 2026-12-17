<?php
/** @var int $galaxy @var int $x @var int $y @var array<int, array{planet: ?array, anomalies: list<array>}> $rows */
$systemKey = $x . ':' . $y;
$occupied = count(array_filter($rows, static fn (array $r): bool => $r['planet'] !== null));
/** @var array{scan: array, slots: array<int, array>}|null $scan */
$scanSlots = $scan['slots'] ?? [];
$scannedAt = $scan['scan']['scanned_at'] ?? null;
?>
<div class="system-view" data-system="<?= e($systemKey) ?>">
    <div class="dialog-head system-head">
        <h2 id="system-title">System <span class="coords"><?= e($systemKey) ?></span></h2>
        <div class="system-nav" role="group" aria-label="Nachbarsysteme">
            <button type="button" class="system-step" data-go="<?= e(($x - 1) . ':' . $y) ?>" aria-label="System links"<?= $x <= App\Controller\MapController::MIN_COORD ? ' disabled' : '' ?>>←</button>
            <button type="button" class="system-step" data-go="<?= e(($x + 1) . ':' . $y) ?>" aria-label="System rechts"<?= $x >= App\Controller\MapController::MAX_COORD ? ' disabled' : '' ?>>→</button>
            <button type="button" class="system-step" data-go="<?= e($x . ':' . ($y - 1)) ?>" aria-label="System oben"<?= $y <= App\Controller\MapController::MIN_COORD ? ' disabled' : '' ?>>↑</button>
            <button type="button" class="system-step" data-go="<?= e($x . ':' . ($y + 1)) ?>" aria-label="System unten"<?= $y >= App\Controller\MapController::MAX_COORD ? ' disabled' : '' ?>>↓</button>
        </div>
        <button type="button" class="dialog-close" data-close-dialog aria-label="Schliessen">×</button>
    </div>
    <div class="dialog-body">
        <div class="system-links">
            <span class="meta"><?= $occupied === 0 ? 'Keine Planeten bekannt' : $occupied . ' von 16 Positionen bekannt' ?> ·
                <?php if ($scannedAt !== null): ?>
                    <?= (int) $scan['scan']['manual'] === 1 ? 'als leer bestätigt' : 'eingelesen' ?> <?= age_badge($scannedAt) ?> von <?= e(user_name($scan['scan']['uploaded_by_display'], $scan['scan']['uploaded_by_name'])) ?>
                <?php else: ?>
                    noch nie eingelesen
                <?php endif; ?></span>
            <span class="system-actions">
                <?php $hasPlayers = array_filter($rows, static fn (array $r): bool => $r['planet'] !== null && $r['planet']['player_id'] !== null) !== []; ?>
                <?php if (!$hasPlayers): ?>
                    <form method="post" action="/systems/mark-empty" class="mark-empty" data-tip="Im Spiel nachgeschaut und hier wohnt niemand? Ein Klick genügt, ohne Einfügen.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="g" value="<?= e($galaxy) ?>">
                        <input type="hidden" name="x" value="<?= e($x) ?>">
                        <input type="hidden" name="y" value="<?= e($y) ?>">
                        <button class="button small" type="submit">Als leer bestätigen</button>
                    </form>
                <?php endif; ?>
                <?= game_system_link($galaxy, $x, $y) ?>
            </span>
        </div>
        <table class="system-table">
            <thead><tr><th class="num">Nr.</th><th>Planet</th><th>Spieler</th><th>Allianz</th><th>Bericht</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $pos => $row):
                $pl = $row['planet'];
                $slot = $scanSlots[$pos] ?? null;
                $fromScan = $pl === null && $row['anomalies'] === [] && $slot !== null && !in_array($slot['kind'], ['empty', 'none'], true);
                $classes = [];
                if ($pl === null && $row['anomalies'] === [] && !$fromScan) {
                    $classes[] = 'is-empty';
                }
                if ($slot !== null && $slot['kind'] === 'npc') {
                    $classes[] = 'slot-npc';
                }
                if ($pl !== null && in_array($pl['diplomacy'] ?? null, ['own', 'ally', 'nap', 'enemy'], true)) {
                    $classes[] = 'dip-row-' . $pl['diplomacy'];
                }
                $isMe = $pl !== null && $myPlayerName !== null && $pl['player_name'] !== null
                    && mb_strtolower($pl['player_name']) === mb_strtolower($myPlayerName);
                if ($isMe) {
                    $classes[] = 'is-me';
                } ?>
                <tr class="<?= e(implode(' ', $classes)) ?>">
                    <td class="num pos"><?= e($pos) ?></td>
                    <td>
                        <?php if ($pl !== null): ?>
                            <a href="/planets/<?= e($pl['id']) ?>" class="coords"><?= e("{$x}:{$y}:{$pos}") ?></a>
                            <?php if ($pl['name']): ?><span class="muted"><?= e($pl['name']) ?></span><?php endif; ?>
                            <?php if ($pl['note']): ?><div class="note-inline"><?= e($pl['note']) ?></div><?php endif; ?>
                        <?php endif; ?>
                        <?php foreach ($row['anomalies'] as $an): ?>
                            <div><span class="tag tag-anomaly"><?= e($an['type']) ?></span> <?= expiry_badge($an['valid_until']) ?>
                                <?php if ($slot !== null && $slot['kind'] === 'anomaly' && $slot['alliance_tag'] !== null): ?><span class="muted">gehalten von [<?= e($slot['alliance_tag']) ?>]</span><?php endif; ?></div>
                        <?php endforeach; ?>
                        <?php if ($fromScan): ?>
                            <?= slot_kind_text($slot, (string) $scannedAt) ?>
                        <?php elseif ($pl !== null && $slot !== null && $slot['kind'] === 'npc'): ?>
                            <span class="tag tag-npc">NPC</span> <?= npc_expiry_text((string) $scannedAt) ?>
                        <?php elseif ($pl === null && $row['anomalies'] === [] && $slot !== null && $slot['kind'] === 'empty'): ?>
                            <span class="muted">leer, Planet mit Voyager erschaffen</span>
                        <?php endif; ?>
                        <?php if ($slot !== null && (int) $slot['debris'] === 1): ?><span class="tag tag-debris" data-tip="Trümmerfeld">TF</span><?php endif; ?>
                        <?php if ($pos === 8): ?><span class="pos-transfer" data-tip="Flüge in andere Systeme laufen immer über Position 8">Übergangspunkt</span><?php endif; ?>
                    </td>
                    <td><?php if ($pl !== null && $pl['player_id'] !== null): ?>
                            <?= player_link($pl['player_id'], $pl['player_name'], $pl['player_status'], $pl['player_branch']) ?>
                            <?php if ($isMe): ?><span class="tag tag-me">Du</span><?php endif; ?>
                        <?php elseif ($fromScan && $slot['kind'] === 'hub'): ?>
                            <span class="muted">Embassy, kein Spieler</span>
                        <?php elseif ($fromScan && $slot['player_name'] !== null): ?>
                            <?= e($slot['player_name']) ?>
                        <?php endif; ?></td>
                    <td><?php if ($pl !== null && $pl['alliance_id'] !== null): ?>
                            <a href="/alliances/<?= e($pl['alliance_id']) ?>"><?= e($pl['alliance_tag']) ?></a> <?= diplomacy_badge($pl['diplomacy']) ?>
                        <?php elseif ($fromScan && $slot['kind'] !== 'anomaly' && $slot['alliance_tag'] !== null): ?>
                            <?= e($slot['alliance_tag']) ?>
                        <?php endif; ?></td>
                    <td><?= $pl !== null && $pl['last_report_at'] ? age_badge($pl['last_report_at']) : '' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($unplacedAnomalies !== []): ?>
            <p class="meta">Anomalien ohne Position:
                <?php foreach ($unplacedAnomalies as $an): ?>
                    <span class="tag tag-anomaly"><?= e($an['type']) ?></span>
                <?php endforeach; ?></p>
        <?php endif; ?>
    </div>
</div>
