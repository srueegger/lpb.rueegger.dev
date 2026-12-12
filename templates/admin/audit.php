<?php
$actions = [
    'create' => 'angelegt', 'update' => 'geändert', 'delete' => 'gelöscht', 'owner_changed' => 'Besitzer gewechselt',
    'login' => 'angemeldet', 'ban' => 'gesperrt', 'unban' => 'entsperrt', 'role_lost' => 'Rolle verloren',
    'logout_role_lost' => 'abgemeldet (Rolle fehlt)',
];
$types = ['report' => 'Bericht', 'player' => 'Spieler', 'planet' => 'Planet', 'alliance' => 'Allianz', 'user' => 'Benutzer', 'anomaly' => 'Anomalie'];
$links = ['report' => '/reports/', 'player' => '/players/', 'planet' => '/planets/', 'alliance' => '/alliances/'];
?>
<h1>Audit-Log</h1>
<?= $view->partial('admin/nav') ?>
<section class="card">
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Zeit</th><th>Wer</th><th>Aktion</th><th>Was</th><th>Details</th></tr></thead>
    <tbody>
    <?php foreach ($entries as $entry): ?>
        <tr>
            <td class="nowrap"><?= e(fmt_datetime($entry['created_at'])) ?></td>
            <td><?= e($entry['user_id'] === null ? 'System' : user_name($entry['display_name'], $entry['username'])) ?></td>
            <td><?= e($actions[$entry['action']] ?? $entry['action']) ?></td>
            <td><?php
                $label = ($types[$entry['entity_type']] ?? $entry['entity_type']) . ' #' . $entry['entity_id'];
                if (isset($links[$entry['entity_type']]) && $entry['action'] !== 'delete'): ?>
                    <a href="<?= e($links[$entry['entity_type']] . $entry['entity_id']) ?>"><?= e($label) ?></a>
                <?php else: ?><?= e($label) ?><?php endif; ?></td>
            <td><code class="details"><?= e($entry['details'] ?? '') ?></code></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</section>
<?= $view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'base' => '/admin/audit']) ?>
