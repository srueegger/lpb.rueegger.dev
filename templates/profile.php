<?php
/** @var App\Game\Research $research */
use App\Game\Research;

$values = $research->toArray();
$shipsBy = [];
foreach ((new App\Game\UnitCatalog())->ships() as $ship) {
    if ($ship->drive !== null) {
        $shipsBy[$ship->drive][] = $ship->name;
    }
}
$groups = [
    'Kampf' => [
        'weapons' => ['effect' => 'percent', 'unit' => 'Feuerkraft'],
        'shields' => ['effect' => 'percent', 'unit' => 'Schildwert'],
        'armor' => ['effect' => 'percent', 'unit' => 'Struktur'],
    ],
    'Spionage' => [
        'espionage' => ['effect' => 'text', 'text' => 'Je höher, desto weniger Sonden brauchst du für einen vollständigen Bericht.'],
    ],
    'Antriebe' => [
        'drive' => ['effect' => 'percent', 'unit' => 'Geschwindigkeit', 'ships' => $shipsBy['drive'] ?? []],
        'impulse' => ['effect' => 'percent', 'unit' => 'Geschwindigkeit', 'ships' => $shipsBy['impulse'] ?? []],
        'hyperspace' => ['effect' => 'percent', 'unit' => 'Geschwindigkeit', 'ships' => $shipsBy['hyperspace'] ?? []],
    ],
];
$groupNotes = [
    'Kampf' => 'Gilt für alle deine Schiffe und Verteidigungsanlagen.',
    'Spionage' => 'Wird mit der Spionagetechnik des Ziels aus dem Bericht verglichen.',
    'Antriebe' => 'Jede Stufe bringt 10 % der Grundgeschwindigkeit der Schiffe mit diesem Antrieb.',
];
?>
<div class="logbook">
    <h1>Meine Forschung</h1>

    <?php if ($welcome): ?>
        <div class="welcome">
            <h2>Willkommen an Bord</h2>
            <p>Trag einmal deine Forschungsstufen ein. Damit rechnet die Datenbank für dich aus, wie viele
                Spionagesonden du brauchst, wie schnell deine Schiffe sind und wie ein Angriff ungefähr ausgeht.
                Die Stufen findest du im Spiel unter Forschung.</p>
        </div>
    <?php endif; ?>

    <form action="/me" method="post" class="ledger">
        <?= csrf_field() ?>
        <?php foreach ($groups as $group => $fields): ?>
            <section class="ledger-group">
                <header class="ledger-head">
                    <h2><?= e($group) ?></h2>
                    <p><?= e($groupNotes[$group]) ?></p>
                </header>
                <?php foreach ($fields as $field => $meta):
                    $id = 'research-' . $field;
                    $level = $values[$field]; ?>
                    <div class="ledger-row">
                        <div class="ledger-label">
                            <label for="<?= e($id) ?>"><?= e(Research::FIELDS[$field]) ?></label>
                            <?php if ($meta['effect'] === 'percent'): ?>
                                <span class="ledger-effect" data-effect-for="<?= e($id) ?>" data-unit="<?= e($meta['unit']) ?>">
                                    <?= $level > 0 ? '+' . e($level * 10) . ' % ' . e($meta['unit']) : 'Kein Bonus' ?>
                                </span>
                            <?php else: ?>
                                <span class="ledger-hint"><?= e($meta['text']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($meta['ships'])): ?>
                                <span class="ledger-hint"><?= e(implode(', ', $meta['ships'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="stepper">
                            <button type="button" class="stepper-btn" data-step="-1" data-target="<?= e($id) ?>" aria-label="<?= e(Research::FIELDS[$field]) ?> eine Stufe tiefer">−</button>
                            <input id="<?= e($id) ?>" type="number" name="<?= e($field) ?>" min="0" max="<?= Research::MAX_LEVEL ?>"
                                   inputmode="numeric" value="<?= e($level) ?>">
                            <button type="button" class="stepper-btn" data-step="1" data-target="<?= e($id) ?>" aria-label="<?= e(Research::FIELDS[$field]) ?> eine Stufe höher">+</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>

        <div class="ledger-actions">
            <button class="button primary" type="submit">Forschung speichern</button>
            <?php if ($updatedAt !== null): ?>
                <span class="meta">Zuletzt gespeichert <?= age_badge($updatedAt) ?></span>
            <?php endif; ?>
        </div>
    </form>
    <p class="hint">Werte und Formeln aus dem Void Pioneers Wiki.</p>
</div>
