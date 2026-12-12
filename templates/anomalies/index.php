<?php $isAdmin = !empty($currentUser['is_admin']); ?>
<h1>Anomalien</h1>

<section class="card">
    <h2>Anomalie erfassen</h2>
    <form action="/anomalies" method="post" class="grid-form">
        <?= csrf_field() ?>
        <label>System (X:Y)
            <input name="system" required placeholder="69:47" value="<?= e($old['system'] ?? '') ?>" inputmode="numeric">
        </label>
        <label>Typ
            <input name="type" required list="anomaly-types" maxlength="100" placeholder="Void-Riss" value="<?= e($old['type'] ?? '') ?>">
        </label>
        <label>Gültig bis
            <input type="datetime-local" name="valid_until" value="<?= e($old['valid_until'] ?? '') ?>">
        </label>
        <label class="wide">Notiz
            <input name="note" maxlength="2000" value="<?= e($old['note'] ?? '') ?>">
        </label>
        <button class="button primary" type="submit">Speichern</button>
        <datalist id="anomaly-types"><?php foreach ($knownTypes as $type): ?><option value="<?= e($type) ?>"><?php endforeach; ?></datalist>
    </form>
    <p class="hint">Ohne Galaxie gilt Galaxie <?= e($defaultGalaxy) ?>. Leeres Ablaufdatum heisst: läuft nicht ab.</p>
</section>

<section class="card">
    <?php if ($anomalies === []): ?>
        <p class="empty">Noch keine Anomalien erfasst.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>System</th><th>Typ</th><th>Ablauf</th><th>Notiz</th><th>Erfasst</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($anomalies as $an):
            $expired = $an['valid_until'] !== null && strtotime($an['valid_until'] . ' UTC') < time(); ?>
            <tr<?= $expired ? ' class="expired"' : '' ?>>
                <td><a class="coords" href="/search?q=<?= e(rawurlencode($an['sys_x'] . ':' . $an['sys_y'])) ?>"><?= e($an['sys_x'] . ':' . $an['sys_y']) ?></a></td>
                <td><span class="tag tag-anomaly"><?= e($an['type']) ?></span></td>
                <td class="nowrap"><?= expiry_badge($an['valid_until']) ?>
                    <?php if ($an['valid_until'] !== null): ?><br><span class="muted"><?= e(fmt_datetime($an['valid_until'])) ?></span><?php endif; ?></td>
                <td><?= e($an['note'] ?? '') ?></td>
                <td class="muted"><?= e(user_name($an['created_by_display'], $an['created_by_name'])) ?>, <?= e(fmt_datetime($an['created_at'])) ?></td>
                <td>
                    <?php if ($isAdmin || (int) $an['created_by'] === (int) $currentUser['id']): ?>
                        <form action="/anomalies/<?= e($an['id']) ?>/delete" method="post" data-confirm="Anomalie löschen?">
                            <?= csrf_field() ?><button class="button small danger" type="submit">Löschen</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>
