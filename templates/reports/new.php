<section class="card">
    <h1>Spionagebericht einfügen</h1>
    <p>Öffne den Bericht im Spiel, markiere den ganzen Text (inklusive Titel «Spionagebericht …»),
        kopiere ihn und füge ihn hier ein. Danach siehst du eine Vorschau, erst dann wird gespeichert.</p>
    <?php if ($error !== null): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form action="/reports/preview" method="post">
        <?= csrf_field() ?>
        <textarea name="report" rows="18" required placeholder="Spionagebericht Name (70:46:3)&#10;…&#10;Zeit: 12.12.2026, 21:59:35&#10;…"><?= e($text) ?></textarea>
        <button class="button primary" type="submit">Vorschau anzeigen</button>
    </form>
</section>
