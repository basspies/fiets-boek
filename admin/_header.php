<?php
/** @var string $adminTitle */
$loggedIn = current_user();

$menu = [
    'index.php'    => 'Overzicht',
    'pages.php'    => 'Pagina\'s',
    'prices.php'   => 'Prijzen',
    'settings.php' => 'Gegevens en openingstijden',
    'photos.php'   => 'Foto\'s',
];
// Schermen die zelf niet in het menu staan, horen bij een ander menu-item.
$belongsTo = ['page.php' => 'pages.php', 'services.php' => 'pages.php', 'photo.php' => 'photos.php'];
$screen = basename($_SERVER['SCRIPT_NAME']);
$screen = $belongsTo[$screen] ?? $screen;
?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> | Beheer Bakfietsgarage</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="<?= $loggedIn ? 'admin' : 'logged-out' ?>" data-lang="<?= e(active_lang()) ?>">
<?php if ($loggedIn): ?>
<a class="skip" href="#main">Naar de inhoud</a>

<header class="topbar">
    <a class="logo" href="<?= e(admin_url()) ?>">Bakfietsgarage<span>Amersfoort</span></a>
    <strong>Beheer</strong>
    <button type="button" class="icon" data-menu aria-expanded="false" aria-controls="menu" aria-label="Menu"><?= ICONS['menu'] ?></button>
</header>

<aside class="side" id="menu">
    <a class="logo" href="<?= e(admin_url()) ?>">Bakfietsgarage<span>Amersfoort</span></a>
    <span class="side-label">Beheer</span>
    <nav aria-label="Beheer">
        <?php foreach ($menu as $file => $label): ?>
            <a href="<?= e(admin_url($file)) ?>"<?= $screen === $file ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="side-bottom">
        <a href="<?= e(admin_url('account.php')) ?>"<?= $screen === 'account.php' ? ' aria-current="page"' : '' ?>>Mijn account</a>
        <a href="<?= e(url('nl/')) ?>" target="_blank" rel="noopener">Bekijk website</a>
        <form method="post" action="<?= e(admin_url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit">Uitloggen</button>
        </form>
    </div>
</aside>
<?php endif; ?>

<main id="main">
    <noscript><p class="flash flash-error">Zet JavaScript aan in je browser. Anders werkt het beheer niet goed.</p></noscript>
