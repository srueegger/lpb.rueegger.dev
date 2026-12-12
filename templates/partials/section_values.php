<?php
/** @var string $section @var ?string $state @var list<array> $values */
?>
<?php if ($state === 'empty'): ?>
    <p class="empty">Nichts vorhanden.</p>
<?php elseif ($state === 'not_visible'): ?>
    <p class="empty">Nicht sichtbar.</p>
<?php elseif ($state === null): ?>
    <p class="empty">Unbekannt.</p>
<?php endif; ?>
<?php if ($values !== []): ?>
    <table class="values">
        <?php foreach ($values as $v): ?>
            <tr class="<?= (int) $v['is_known'] === 1 ? '' : 'unknown' ?>">
                <th><?= e($v['item_key']) ?><?php if ((int) $v['is_known'] !== 1): ?> <span class="tag tag-warn">nicht erkannt</span><?php endif; ?></th>
                <td class="num"><?= e(report_value_text($v)) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
