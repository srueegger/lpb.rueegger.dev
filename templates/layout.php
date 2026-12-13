<?php
/** @var string $content */
/** @var ?string $title */
/** @var ?array $currentUser */
/** @var string $currentPath */
$flashes = App\Core\Session::takeFlashes();
$nav = [
    '/reports/new' => 'Einfügen',
    '/reports' => 'Neueste Berichte',
    '/systems' => 'Systeme',
    '/inactive' => 'Inaktive',
    '/alliances' => 'Allianzen',
    '/anomalies' => 'Anomalien',
    '/map' => 'Karte',
    '/tools/combat' => 'Kampf',
    '/tools/ships' => 'Schiffe',
];
?><!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' : '') ?>LPB Allianzdatenbank</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <meta name="theme-color" content="#17151a">
    <link rel="stylesheet" href="/assets/app.css?v=31">
    <script src="/assets/app.js?v=15" defer></script>
</head>
<body>
<header class="topbar">
<div class="topbar-inner">
    <a class="brand" href="/" aria-label="LPB Allianzdatenbank, zur Übersicht" title="LPB Allianzdatenbank"><span class="brand-mark">LPB</span><span class="brand-flag" aria-hidden="true">🏴‍☠️</span></a>
    <?php if ($currentUser !== null): ?>
        <form class="topsearch" action="/search" method="get" role="search">
            <input type="search" name="q" placeholder="Suche nach Spieler, Allianz oder Koordinaten (z.B. Artos, IW, 70:46, 70:46:3)" aria-label="Suche" data-suggest autocomplete="off"
                   value="<?= e($_GET['q'] ?? '') ?>">
        </form>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-menu" aria-label="Menü öffnen">
            <span class="menu-toggle-bars" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <div class="menu" id="main-menu">
        <div class="menu-inner">
        <nav class="mainnav">
            <?php foreach ($nav as $href => $label): ?>
                <a href="<?= e($href) ?>"<?= $currentPath === $href ? ' class="active"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if (!empty($currentUser['is_admin'])): ?>
                <a href="/admin/users"<?= str_starts_with($currentPath, '/admin') ? ' class="active"' : '' ?>>Admin</a>
            <?php endif; ?>
        </nav>
        <div class="userbox">
            <?php if (!empty($currentUser['avatar'])): ?>
                <img class="avatar" alt="" title="<?= e(user_name($currentUser['display_name'], $currentUser['username'])) ?>" src="https://cdn.discordapp.com/avatars/<?= e($currentUser['discord_id']) ?>/<?= e($currentUser['avatar']) ?>.png?size=64">
            <?php endif; ?>
            <span class="username"><?= e(user_name($currentUser['display_name'], $currentUser['username'])) ?></span>
            <a href="/me" class="<?= $currentPath === '/me' ? 'active' : '' ?>">Mein Profil</a>
            <form action="/logout" method="post"><?= csrf_field() ?><button class="link" type="submit">Abmelden</button></form>
        </div>
        </div>
        </div>
    <?php endif; ?>
</div>
</header>
<main class="container">
    <?php if ($currentUser !== null && $myResearch === null && $currentPath !== '/me'): ?>
        <div class="flash flash-info research-hint">Du hast dein Profil noch nicht ausgefüllt. Die Rechner nehmen sonst Forschungsstufe 0 an.
            <a href="/me">Jetzt eintragen</a></div>
    <?php endif; ?>
    <?php foreach ($flashes as $flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?><?= ($flash['link_url'] ?? null) !== null ? ' has-link' : '' ?>"><?= e($flash['message']) ?>
            <?php if (($flash['link_url'] ?? null) !== null): ?> <a href="<?= e($flash['link_url']) ?>"><?= e($flash['link_label'] ?? 'Ansehen') ?></a><?php endif; ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="footer">
    LPB · Lustige Piratenbande · Nur für Allianzmitglieder.
    <?php if ($changelog !== []): ?>
        <button type="button" class="version-link" data-open-dialog="changelog" aria-haspopup="dialog">Version <?= e($changelog[0]['version']) ?></button>
    <?php endif; ?>
</footer>
<?php if ($changelog !== []): ?>
<dialog id="changelog" class="dialog" aria-labelledby="changelog-title">
    <div class="dialog-head">
        <h2 id="changelog-title">Was ist neu?</h2>
        <button type="button" class="dialog-close" data-close-dialog aria-label="Schliessen">×</button>
    </div>
    <div class="dialog-body">
        <?php foreach ($changelog as $i => $release): ?>
            <section class="release<?= $i === 0 ? ' release-current' : '' ?>">
                <h3>Version <?= e($release['version']) ?><?php if ($release['date'] !== null): ?> <span class="muted"><?= e($release['date']) ?></span><?php endif; ?></h3>
                <ul>
                    <?php foreach ($release['items'] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
        <?php if ($revision !== null): ?><p class="meta">Build <?= e($revision) ?></p><?php endif; ?>
    </div>
</dialog>
<?php endif; ?>
</body>
</html>
