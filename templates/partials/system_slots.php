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
    <?php
    $ownLower = array_map('mb_strtolower', $ownTags ?? []);
    foreach ($slots as $pos => $slot):
        $kind = $slot['kind'];
        $classes = ['slot-' . $kind];
        $isMe = $kind === 'player' && $myPlayerName !== null && $slot['player_name'] !== null
            && mb_strtolower($slot['player_name']) === mb_strtolower($myPlayerName);
        if ($slot['alliance_tag'] !== null && $kind === 'player' && in_array(mb_strtolower($slot['alliance_tag']), $ownLower, true)) {
            $classes[] = 'dip-row-own';
        }
        if ($isMe) {
            $classes[] = 'is-me';
        } ?>
        <tr class="<?= e(implode(' ', $classes)) ?>">
            <td class="num pos"><?= e($pos) ?></td>
            <td>
                <?= slot_kind_text($slot, $observedUtc) ?>
                <?php if ($kind === 'anomaly' && ($knownAnomalies[$pos] ?? []) === []): ?>
                    <a class="small-link" href="/anomalies?system=<?= e("{$x}:{$y}:{$pos}") ?>">als Anomalie erfassen</a>
                <?php endif; ?>
                <?php if ($slot['debris']): ?><span class="tag tag-debris" data-tip="Trümmerfeld">TF</span><?php endif; ?>
            </td>
            <td><?php if ($slot['player_name'] !== null): ?><?= e($slot['player_name']) ?><?php if ($slot['status_code'] !== null): ?> <span class="muted">(<?= e($slot['status_code']) ?>)</span><?php endif; ?><?php endif; ?>
                <?php if ($isMe): ?><span class="tag tag-me">Du</span><?php endif; ?></td>
            <td><?= $slot['alliance_tag'] !== null ? e('[' . $slot['alliance_tag'] . ']') : '' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
