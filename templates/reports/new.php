<section class="card">
    <h1>Bericht oder System einfügen</h1>
    <p>Öffne im Spiel einen Spionagebericht oder ein Sonnensystem, markiere die ganze Seite (Strg+A bzw. Cmd+A),
        kopiere sie und füge sie hier ein. Was es ist, wird automatisch erkannt. Menü, Nachrichtenliste und Flüge
        werden ignoriert. Danach siehst du eine Vorschau, erst dann wird gespeichert.</p>
    <p class="hint">Ein Sonnensystem liefert Spieler, Allianz, Status wie (i) oder (u), freie Positionen, Marauder und Anomalien,
        aber keine Ressourcen oder Gebäude.</p>
    <?php if ($error !== null): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form action="/reports/preview" method="post">
        <?= csrf_field() ?>
        <textarea name="report" rows="18" required autofocus placeholder="Ganze Seite des Spionageberichts oder des Sonnensystems"><?= e($text) ?></textarea>
        <?php if ((int) ($currentUser['skip_preview'] ?? 0) === 1): ?>
            <button class="button primary" type="submit">Speichern</button>
            <span class="meta">Ohne Vorschau, <a href="/me">im Profil umstellen</a></span>
        <?php else: ?>
            <button class="button primary" type="submit">Vorschau anzeigen</button>
        <?php endif; ?>
    </form>
</section>
