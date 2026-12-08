<?php
/** @var ?string $key  @var ?array $page */
$other = lang() === 'nl' ? 'en' : 'nl';
$title = $page ? field($page, 'title') : t('not_found');
$nav = ['diensten', 'prijzen', 'merken', 'service', 'over-ons'];
?>
<!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Bakfietsgarage Amersfoort</title>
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
<header class="site-header">
    <div class="wrap header-row">
        <a class="logo" href="<?= e(page_url('home')) ?>">Bakfietsgarage<span>Amersfoort</span></a>
        <a class="lang-switch" href="<?= e($page ? page_url($key, $other) : url($other . '/')) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><?= strtoupper($other) ?></a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="<?= e(t('menu')) ?>"><span aria-hidden="true"></span></button>
        <nav class="main-nav" id="main-nav" aria-label="<?= e(t('menu')) ?>">
            <?php foreach ($nav as $k): ?>
                <a href="<?= e(page_url($k)) ?>"<?= $key === $k ? ' aria-current="page"' : '' ?>><?= e(t('nav_' . $k)) ?></a>
            <?php endforeach; ?>
            <a class="btn btn-solid" href="<?= e(page_url('contact')) ?>"<?= $key === 'contact' ? ' aria-current="page"' : '' ?>><?= e(t('nav_contact')) ?></a>
        </nav>
    </div>
</header>

<main id="main">
    <?php
    if (!$page) {
        require ROOT . '/templates/pages/404.php';
    } elseif (is_file(ROOT . "/templates/pages/{$key}.php")) {
        require ROOT . "/templates/pages/{$key}.php";
    } else {
        require ROOT . '/templates/pages/page.php';
    }
    ?>
</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div><strong>Bakfietsgarage Amersfoort</strong><br><?= e(t('part_of')) ?></div>
        <div><?= e(setting('address_line1')) ?><br><?= e(setting('address_line2')) ?></div>
        <div><strong><?= e(t('by_appointment')) ?></strong><br><?= nl2br(e(setting_lang('opening_hours'))) ?></div>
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
document.querySelector('.menu-toggle').addEventListener('click', function () {
    this.setAttribute('aria-expanded', String(this.getAttribute('aria-expanded') !== 'true'));
});
</script>
</body>
</html>
