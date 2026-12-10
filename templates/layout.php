<?php
/** @var ?string $key  @var ?array $page */
$other = lang() === 'nl' ? 'en' : 'nl';
$nav = ['diensten', 'prijzen', 'merken', 'service', 'over-ons'];
?>
<!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page ? seo_title($page) : t('not_found') . ' | Bakfietsgarage Amersfoort') ?></title>
    <?php if ($page): ?>
        <meta name="description" content="<?= e(field($page, 'meta')) ?>">
        <?php foreach (LANGS as $l): ?>
            <link rel="alternate" hreflang="<?= $l ?>" href="<?= e(page_url($key, $l)) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
</head>
<body>
<a class="skip" href="#main"><?= e(t('skip')) ?></a>
<?php if (($notice = notice()) !== ''): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif; ?>
<header class="site-header">
    <div class="wrap header-row">
        <a class="logo" href="<?= e(page_url('home')) ?>">Bakfietsgarage<span>Amersfoort</span></a>
        <a class="lang-switch" href="<?= e($page ? page_url($key, $other) : url($other . '/')) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><?= strtoupper($other) ?></a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="<?= e(t('menu')) ?>"><span aria-hidden="true"></span></button>
        <nav class="main-nav" id="main-nav" aria-label="<?= e(t('menu')) ?>">
            <?php foreach ($nav as $k): ?>
                <a href="<?= e(page_url($k)) ?>"><?= e(t('nav_' . $k)) ?></a>
            <?php endforeach; ?>
            <a class="btn btn-solid" href="<?= e(page_url('contact')) ?>"><?= e(t('nav_contact')) ?></a>
        </nav>
    </div>
</header>

<main id="main">
    <?php require ROOT . '/templates/pages/' . ($page ? 'home' : '404') . '.php'; ?>
</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div><strong>Bakfietsgarage Amersfoort</strong><br><?= e(t('part_of')) ?></div>
        <div><?= e(setting('address_line1')) ?><br><?= e(setting('address_line2')) ?></div>
        <div><strong><?= e(setting_lang('contact_bar')) ?></strong><br><?= opening_hours_html() ?></div>
        <div>
            <a href="<?= e(phone_link()) ?>"><?= e(setting('phone')) ?></a><br>
            <a href="<?= e(mail_link()) ?>"><?= e(setting('email')) ?></a><br>
            <?php if (setting('whatsapp') !== ''): ?><a href="<?= e(whatsapp_link()) ?>">WhatsApp</a><?php endif; ?>
        </div>
    </div>
</footer>

<details class="fab">
    <summary><?= e(t('contact')) ?></summary>
    <div class="fab-menu">
        <?php if (setting('whatsapp') !== ''): ?><a href="<?= e(whatsapp_link()) ?>">WhatsApp</a><?php endif; ?>
        <a href="<?= e(phone_link()) ?>"><?= e(t('call')) ?></a>
        <a href="<?= e(mail_link()) ?>"><?= e(t('email')) ?></a>
    </div>
</details>
<script>
var toggle = document.querySelector('.menu-toggle');
toggle.addEventListener('click', function () {
    toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true'));
});
// Mobiel menu dicht na het kiezen van een sectie.
document.getElementById('main-nav').addEventListener('click', function (ev) {
    if (ev.target.closest('a')) toggle.setAttribute('aria-expanded', 'false');
});
</script>
</body>
</html>
