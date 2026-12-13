<?php
/**
 * The 16 positions as seen in a pasted system view.
 *
 * @var int $x @var int $y @var string $observedUtc
 * @var array<int, array<string, mixed>> $slots keyed by position
 * @var array<int, list<array<string, mixed>>> $knownAnomalies
 */
?>
<table class="system-table">
    <thead><tr><th class="num">Nr.</th><th>Planet</th><th>Spieler</th><th>Allianz</th></tr></thead>
    <tbody>
    <?php foreach ($slots as $pos => $slot):
        $kind = $slot['kind']; ?>
        <tr class="slot-<?= e($kind) ?>">
            <td class="num pos"><?= e($pos) ?></td>
            <td>
                <?= slot_kind_text($slot, $observedUtc) ?>
                <?php if ($kind === 'anomaly' && ($knownAnomalies[$pos] ?? []) === []): ?>
                    <a class="small-link" href="/anomalies?system=<?= e("{$x}:{$y}:{$pos}") ?>">als Anomalie erfassen</a>
                <?php endif; ?>
                <?php if ($slot['debris']): ?><span class="tag tag-debris" title="Trümmerfeld">TF</span><?php endif; ?>
            </td>
            <td><?php if ($slot['player_name'] !== null): ?><?= e($slot['player_name']) ?><?php if ($slot['status_code'] !== null): ?> <span class="muted">(<?= e($slot['status_code']) ?>)</span><?php endif; ?><?php endif; ?></td>
            <td><?= $slot['alliance_tag'] !== null ? e('[' . $slot['alliance_tag'] . ']') : '' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
