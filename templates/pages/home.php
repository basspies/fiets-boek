<?php
/** @var array $page */
// One-pager: hero, teasers en "Waarom", daarna elke CMS-pagina als sectie met de slug als anker.
$brands = ['urban-arrow' => 'Urban Arrow', 'gazelle-makki' => 'Gazelle Makki', 'lovens' => 'Lovens', 'carqon' => 'Carqon', 'winora' => 'Winora'];
// Welke prijs op de homepagina staat, kies je in het CMS bij Prijzen.
$fromPrice = home_price();
// Het CMS-voorbeeld geeft hier een concept van één pagina mee; de rest komt uit de database.
$home = $page['page_key'] === 'home' ? $page : get_page('home');
$sections = ['diensten', 'prijzen', 'merken', 'service', 'over-ons', 'contact'];
// CMS-tussenkoppen (##) worden h3, want de sectietitel is al h2.
$body = fn (array $row) => str_replace(['<h2>', '</h2>'], ['<h3>', '</h3>'], text_to_html(field($row, 'body')));
?>
<section class="wrap hero">
    <div class="hero-text">
        <h1><?= e(t('home_question')) ?></h1>
        <p class="lead"><?= e(field($home, 'intro')) ?></p>
        <div class="actions">
            <a class="btn btn-solid" href="<?= e(page_url('contact')) ?>"><?= e(t('make_appointment')) ?></a>
            <a class="btn" href="<?= e(phone_link()) ?>"><?= e(t('call_us')) ?> <?= e(setting('phone')) ?></a>
        </div>
    </div>
    <ul class="brands">
        <?php foreach ($brands as $slug => $name): ?>
            <li>
                <a class="brand-card" href="<?= e(page_url('merken')) ?>">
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

<?php if (trim(field($home, 'body')) !== ''): ?>
<section class="why">
    <div class="wrap why-inner"><?= text_to_html(field($home, 'body')) ?></div>
</section>
<?php endif; ?>

<?php foreach ($sections as $k):
    $sec = $k === $page['page_key'] ? $page : get_page($k);
    if (!$sec) continue;
    $image = upload_url($sec['image']);
?>
<section class="section section-<?= $k ?>" id="<?= e(PAGES[$k][lang()]) ?>" aria-labelledby="h-<?= $k ?>">
    <div class="wrap section-inner">
        <div class="section-text">
            <h2 id="h-<?= $k ?>"><?= e(field($sec, 'title')) ?></h2>
            <p class="lead"><?= e(field($sec, 'intro')) ?></p>
            <?= $body($sec) ?>
        </div>

        <?php if ($k === 'diensten'): ?>
            <ul class="cards">
                <?php foreach (db_all('SELECT * FROM services WHERE active = 1 ORDER BY sort_order, id') as $s): ?>
                    <li><h3><?= e(field($s, 'title')) ?></h3><p><?= e(field($s, 'text')) ?></p></li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($k === 'prijzen'): ?>
            <div class="price-groups">
                <?php foreach (price_groups() as $group): ?>
                    <h3><?= e(field($group, 'name')) ?></h3>
                    <ul class="price-list">
                        <?php foreach ($group['rows'] as $p): ?>
                            <li>
                                <div><h4><?= e(field($p, 'title')) ?></h4><?php if (trim(field($p, 'text')) !== ''): ?><p><?= e(field($p, 'text')) ?></p><?php endif; ?></div>
                                <strong><?= e(trim($p['price']) !== '' ? $p['price'] : t('on_request')) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
            </div>
        <?php elseif ($k === 'merken'): ?>
            <ul class="cards">
                <?php foreach ($brands as $slug => $name): ?>
                    <li id="<?= $slug ?>"><h3><?= e($name) ?></h3><p><?= e(t('maintenance_repair')) ?></p></li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($k === 'contact'): ?>
            <div class="contact-box">
                <div class="actions">
                    <a class="btn btn-solid" href="<?= e(phone_link()) ?>"><?= e(t('call_us')) ?> <?= e(setting('phone')) ?></a>
                    <?php if (setting('whatsapp') !== ''): ?><a class="btn" href="<?= e(whatsapp_link()) ?>"><?= e(t('whatsapp_us')) ?></a><?php endif; ?>
                    <a class="btn" href="<?= e(mail_link()) ?>"><?= e(setting('email')) ?></a>
                </div>
                <p><?= e(setting('address_line1')) ?><br><?= e(setting('address_line2')) ?></p>
                <p><strong><?= e(setting_lang('contact_bar')) ?></strong><br><?= opening_hours_html() ?></p>
            </div>
        <?php elseif ($image): ?>
            <img src="<?= e($image) ?>" alt="" loading="lazy">
        <?php elseif ($k === 'over-ons'): ?>
            <div class="about-art"><?php require ROOT . '/templates/bike.svg.php' ?></div>
        <?php endif; ?>
    </div>
</section>
<?php endforeach; ?>
