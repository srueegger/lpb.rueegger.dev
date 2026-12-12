<section class="card narrow login">
    <h1><span class="brand-mark">LPB</span> <span class="brand-flag" aria-hidden="true">🏴‍☠️</span> Allianzdatenbank</h1>
    <p>Zugang nur für Mitglieder der Lustigen Piratenbande. Die Anmeldung läuft über Discord.
        Du brauchst die LPB-Rolle auf dem Void Pioneers Server.</p>
    <a class="button primary big" href="/auth/discord">Mit Discord anmelden</a>
    <?php if ($devLogin): ?>
        <form action="/auth/dev" method="post" class="devlogin">
            <?= csrf_field() ?>
            <button type="submit" class="button">Lokal ohne Discord anmelden (nur Entwicklung)</button>
        </form>
    <?php endif; ?>
</section>
