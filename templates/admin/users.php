<h1>Benutzer</h1>
<?= $view->partial('admin/nav') ?>
<section class="card">
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Name</th><th>Discord-ID</th><th>Letzte Aktivität</th><th>Letzter Login</th><th>Rolle geprüft</th><th class="num">Berichte</th><th class="num">Systeme</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><strong><?= e(user_name($u['display_name'], $u['username'])) ?></strong> <span class="muted">@<?= e($u['username']) ?></span>
                <?php if ((int) $u['is_admin'] === 1): ?><span class="tag">Admin</span><?php endif; ?></td>
            <td class="muted"><?= e($u['discord_id']) ?></td>
            <td data-tip="Letztes Einfügen, Bearbeiten, Bestätigen oder Anmelden"><?= $u['last_activity_at'] ? age_badge($u['last_activity_at']) : '–' ?></td>
            <td><?= $u['last_login_at'] ? age_badge($u['last_login_at']) : '–' ?></td>
            <td><?= $u['roles_checked_at'] ? age_badge($u['roles_checked_at']) : '–' ?></td>
            <td class="num"><?= e($u['report_count']) ?></td>
            <td class="num"><?= e(fmt_number($u['system_count'])) ?>
                <?php if ((int) $u['system_manual_count'] > 0): ?><div class="muted small-num" data-tip="Mit einem Klick als leer bestätigt, ohne Einfügen">davon <?= e(fmt_number($u['system_manual_count'])) ?> leer bestätigt</div><?php endif; ?></td>
            <td><?= (int) $u['is_banned'] === 1 ? '<span class="tag tag-warn">gesperrt</span>' : 'aktiv' ?></td>
            <td>
                <?php if ((int) $u['id'] !== (int) $currentUser['id']): ?>
                <form action="/admin/users/<?= e($u['id']) ?>/ban" method="post"
                      data-confirm="<?= (int) $u['is_banned'] === 1 ? 'Sperre aufheben?' : 'Benutzer sperren? Er wird sofort abgemeldet.' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="banned" value="<?= (int) $u['is_banned'] === 1 ? '0' : '1' ?>">
                    <button class="button small<?= (int) $u['is_banned'] === 1 ? '' : ' danger' ?>" type="submit"><?= (int) $u['is_banned'] === 1 ? 'Entsperren' : 'Sperren' ?></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</section>
