<?= diplomacy_warning($alliance['diplomacy'], $alliance['tag']) ?>
<h1>Allianz <?= e($alliance['tag']) ?> <?= diplomacy_badge($alliance['diplomacy']) ?> <?= $alliance['name'] ? '<span class="muted">' . e($alliance['name']) . '</span>' : '' ?></h1>
<section class="card">
    <?php if ($alliance['note']): ?><p class="note"><?= nl2br(e($alliance['note'])) ?></p><?php endif; ?>
    <?= changed_by($alliance['updated_at'], $alliance['updated_by_display'], $alliance['updated_by_name']) ?>
    <details class="edit">
        <summary>Name, Diplomatie und Notiz bearbeiten</summary>
        <form action="/alliances/<?= e($alliance['id']) ?>" method="post" class="stack">
            <?= csrf_field() ?>
            <label>Name <input name="name" maxlength="100" value="<?= e($alliance['name'] ?? '') ?>"></label>
            <label>Diplomatie
                <select name="diplomacy">
                    <?php foreach (App\Repository\AllianceRepository::DIPLOMACY as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $alliance['diplomacy'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Notiz <textarea name="note" rows="3"><?= e($alliance['note'] ?? '') ?></textarea></label>
            <button class="button primary" type="submit">Speichern</button>
        </form>
    </details>
</section>

<section class="card">
    <h2>Mitglieder (<?= count($players) ?>)</h2>
    <?php if ($players === []): ?><p class="empty">Keine Mitglieder bekannt.</p>
    <?php else: ?><?= $view->partial('partials/player_table', ['players' => $players, 'showAlliance' => false]) ?><?php endif; ?>
</section>

<section class="card">
    <h2>Planeten (<?= count($planets) ?>)</h2>
    <?php if ($planets === []): ?><p class="empty">Keine Planeten bekannt.</p>
    <?php else: ?><?= $view->partial('partials/planet_table', ['planets' => $planets, 'showPlayer' => true]) ?><?php endif; ?>
</section>
