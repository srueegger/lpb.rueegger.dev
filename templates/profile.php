<?php use App\Game\Research; ?>
<h1>Meine Forschung</h1>
<?php if ($welcome): ?>
    <div class="welcome">
        <h2>Willkommen an Bord</h2>
        <p>Trag einmal deine Forschungsstufen ein. Damit rechnet die Datenbank für dich aus, wie viele Spionagesonden
            du für einen Bericht brauchst, wie schnell deine Schiffe sind und wie ein Angriff ungefähr ausgeht.
            Du findest die Stufen im Spiel unter Forschung. Du kannst sie hier jederzeit anpassen.</p>
    </div>
<?php endif; ?>
<section class="card">
    <form action="/me" method="post" class="research-form">
        <?= csrf_field() ?>
        <fieldset>
            <legend>Kampf</legend>
            <?php foreach (['weapons', 'shields', 'armor'] as $field): ?>
                <label><?= e(Research::FIELDS[$field]) ?>
                    <input type="number" name="<?= e($field) ?>" min="0" max="<?= Research::MAX_LEVEL ?>" inputmode="numeric" value="<?= e($research->toArray()[$field]) ?>">
                </label>
            <?php endforeach; ?>
        </fieldset>
        <fieldset>
            <legend>Spionage</legend>
            <label><?= e(Research::FIELDS['espionage']) ?>
                <input type="number" name="espionage" min="0" max="<?= Research::MAX_LEVEL ?>" inputmode="numeric" value="<?= e($research->espionage) ?>">
            </label>
        </fieldset>
        <fieldset>
            <legend>Antriebe</legend>
            <?php foreach (['drive', 'impulse', 'hyperspace'] as $field): ?>
                <label><?= e(Research::FIELDS[$field]) ?>
                    <input type="number" name="<?= e($field) ?>" min="0" max="<?= Research::MAX_LEVEL ?>" inputmode="numeric" value="<?= e($research->toArray()[$field]) ?>">
                </label>
            <?php endforeach; ?>
        </fieldset>
        <div class="form-actions">
            <button class="button primary" type="submit">Forschung speichern</button>
            <?php if ($updatedAt !== null): ?>
                <span class="meta">Zuletzt gespeichert <?= age_badge($updatedAt) ?></span>
            <?php endif; ?>
        </div>
    </form>
</section>
<p class="hint">Jede Stufe Waffen-, Schildsysteme und Materialforschung bringt +10 % Feuerkraft, Schildwert und Struktur aller Schiffe und Verteidigungsanlagen.
    Jede Antriebsstufe bringt +10 % der Grundgeschwindigkeit der Schiffe mit diesem Antrieb.
    Quelle: Void Pioneers Wiki.</p>
