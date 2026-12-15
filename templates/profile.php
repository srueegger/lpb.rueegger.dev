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
    <h1>Mein Profil</h1>

    <?php if ($welcome): ?>
        <div class="welcome">
            <h2>Willkommen an Bord</h2>
            <p>Trag einmal deine Forschungsstufen und deinen üblichen Beuteanteil ein. Damit rechnet die Datenbank
                für dich aus, wie viele Spionagesonden und Frachter du brauchst und wie schnell und stark deine Schiffe
                sind. Die Stufen findest du im Spiel unter Forschung.</p>
        </div>
    <?php endif; ?>

    <form action="/me" method="post" class="ledger">
        <?= csrf_field() ?>
        <section class="ledger-group">
            <header class="ledger-head">
                <h2>Im Spiel</h2>
                <p>Damit werden deine eigenen Planeten auf der Karte und in den Systemen markiert.</p>
            </header>
            <div class="ledger-row">
                <div class="ledger-label">
                    <label for="player-name">Spielername</label>
                    <span class="ledger-hint">Genau so geschrieben wie im Spiel.</span>
                </div>
                <input id="player-name" class="ledger-text" name="player_name" maxlength="100" autocomplete="off"
                       value="<?= e($playerName ?? '') ?>" placeholder="z.B. kim88">
            </div>
        </section>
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

        <section class="ledger-group">
            <header class="ledger-head">
                <h2>Kolonien</h2>
                <p>Damit rechnet der Planetenplaner auf der Karte, wo deine nächsten Planeten am meisten Sicht bringen.</p>
            </header>
            <div class="ledger-row">
                <div class="ledger-label">
                    <label for="research-astronomy">Astronomie</label>
                    <span class="ledger-effect" data-effect-for="research-astronomy" data-effect-kind="radius">
                        Sichtweite <?= e(number_format(App\Game\PlanetPlanner::radius($values['astronomy']), 2, ',', '')) ?> Systeme
                    </span>
                    <span class="ledger-hint">Radius um jeden deiner Planeten, in dem du andere Systeme auf der Karte siehst.</span>
                </div>
                <div class="stepper">
                    <button type="button" class="stepper-btn" data-step="-1" data-target="research-astronomy" aria-label="Astronomie eine Stufe tiefer">−</button>
                    <input id="research-astronomy" type="number" name="astronomy" min="0" max="<?= Research::MAX_LEVEL ?>"
                           inputmode="numeric" value="<?= e($values['astronomy']) ?>">
                    <button type="button" class="stepper-btn" data-step="1" data-target="research-astronomy" aria-label="Astronomie eine Stufe höher">+</button>
                </div>
            </div>
            <div class="ledger-row">
                <div class="ledger-label">
                    <span class="ledger-name" id="branch-label">Zweig</span>
                    <span class="ledger-hint">Händler können 13 Planeten haben, Krieger 9 (Startplanet mitgezählt).</span>
                </div>
                <div class="segmented" role="radiogroup" aria-labelledby="branch-label">
                    <?php foreach ($branches as $value => $label): ?>
                        <label class="segment">
                            <input type="radio" name="branch" value="<?= e($value) ?>"<?= $branch === $value ? ' checked' : '' ?>>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="ledger-group">
            <header class="ledger-head">
                <h2>Raubzüge</h2>
                <p>Wird im Frachter-Rechner und bei den Inaktiven vorausgewählt.</p>
            </header>
            <div class="ledger-row">
                <div class="ledger-label">
                    <span class="ledger-name" id="loot-label">Beuteanteil</span>
                    <span class="ledger-hint">Wie viel der Ressourcen eines Ziels du normalerweise mitnehmen kannst.</span>
                </div>
                <div class="segmented" role="radiogroup" aria-labelledby="loot-label">
                    <?php foreach ($lootChoices as $choice): ?>
                        <label class="segment">
                            <input type="radio" name="loot_percent" value="<?= e($choice) ?>"<?= $lootPercent === $choice ? ' checked' : '' ?>>
                            <span><?= e($choice) ?> %</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="ledger-group">
            <header class="ledger-head">
                <h2>Einfügen</h2>
                <p>Gilt für Spionageberichte und Sonnensysteme.</p>
            </header>
            <div class="ledger-row">
                <div class="ledger-label">
                    <label for="skip-preview">Ohne Vorschau speichern</label>
                    <span class="ledger-hint">Eingefügter Text wird sofort gespeichert. Fehler im Text werden weiterhin
                        gemeldet, ein schon gespeicherter Bericht wird nicht doppelt angelegt.</span>
                </div>
                <label class="switch">
                    <input id="skip-preview" type="checkbox" name="skip_preview" value="1" role="switch"<?= $skipPreview ? ' checked' : '' ?>>
                    <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                </label>
            </div>
        </section>

        <div class="ledger-actions">
            <button class="button primary" type="submit">Profil speichern</button>
            <?php if ($updatedAt !== null): ?>
                <span class="meta">Zuletzt gespeichert <?= age_badge($updatedAt) ?></span>
            <?php endif; ?>
        </div>
    </form>
    <p class="hint">Werte und Formeln aus dem Void Pioneers Wiki.</p>
</div>
