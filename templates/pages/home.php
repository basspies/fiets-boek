<?php
/** @var array $page */
$brands = ['urban-arrow' => 'Urban Arrow', 'gazelle-makki' => 'Gazelle Makki', 'lovens' => 'Lovens'];
// shortcut: prijs is vrije tekst, dus "vanaf" = eerste prijs in de CMS-volgorde; echte minimum als prijs een getal wordt.
$fromPrice = db_one("SELECT price FROM prices WHERE active = 1 AND price <> '' ORDER BY sort_order, id")['price'] ?? null;
$about = get_page('over-ons');
$aboutImage = $about ? upload_url($about['image']) : null;
?>
<section class="wrap hero">
    <div class="hero-text">
        <h1><?= e(t('home_question')) ?></h1>
        <p class="lead"><?= e(field($page, 'intro')) ?></p>
        <div class="actions">
            <a class="btn btn-solid" href="<?= e(page_url('contact')) ?>"><?= e(t('make_appointment')) ?></a>
            <a class="btn" href="<?= e(phone_link()) ?>"><?= e(t('call_us')) ?> <?= e(setting('phone')) ?></a>
        </div>
    </div>
    <ul class="brands">
        <?php foreach ($brands as $slug => $name): ?>
            <li>
                <a class="brand-card" href="<?= e(page_url('merken')) ?>#<?= $slug ?>">
                    <span class="brand-photo brand-<?= $slug ?>" aria-hidden="true"><?php require ROOT . '/templates/bike.svg.php' ?></span>
                    <span class="brand-body"><strong><?= e($name) ?></strong><span><?= e(t('maintenance_repair')) ?> &rarr;</span></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="wrap teasers" aria-label="<?= e(t('nav_diensten')) ?>">
    <div>
        <h2><?= e(t('maintenance')) ?></h2>
        <p><?= e(t('maintenance_text')) ?></p>
        <a href="<?= e(page_url('prijzen')) ?>"><?= e($fromPrice ? t('from') . ' ' . $fromPrice : t('nav_prijzen')) ?></a>
    </div>
    <div>
        <h2><?= e(t('repair')) ?></h2>
        <p><?= e(t('repair_text')) ?></p>
        <a href="<?= e(page_url('diensten')) ?>"><?= e(t('all_services')) ?></a>
    </div>
    <div>
        <h2><?= e(t('nav_service')) ?></h2>
        <p><?= e(t('service_text')) ?></p>
        <a href="<?= e(page_url('service')) ?>"><?= e(t('how_it_works')) ?></a>
    </div>
</section>

<?php if (trim(field($page, 'body')) !== ''): ?>
<section class="why">
    <div class="wrap why-inner"><?= text_to_html(field($page, 'body')) ?></div>
</section>
<?php endif; ?>

<?php if ($about): ?>
<section class="wrap about">
    <?php if ($aboutImage): ?>
        <img src="<?= e($aboutImage) ?>" alt="" loading="lazy">
    <?php else: ?>
        <div class="about-art"><?php require ROOT . '/templates/bike.svg.php' ?></div>
    <?php endif; ?>
    <div>
        <h2><?= e(t('about_heading')) ?></h2>
        <p><?= e(field($about, 'intro')) ?></p>
        <a href="<?= e(page_url('over-ons')) ?>"><?= e(t('more_about')) ?></a>
    </div>
</section>
<?php endif; ?>
