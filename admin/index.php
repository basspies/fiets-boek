<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require __DIR__ . '/_content.php';
$user = require_login();

// Op de telefoon kun je de tijdelijke melding hier meteen aan- of uitzetten.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $on = isset($_POST['notice_active']);
    if ($on && setting('notice_nl') === '') {
        flash('Vul eerst in wat er in de melding moet staan.', 'error');
        redirect(admin_url('settings.php#melding'));
    }
    save_setting('notice_active', $on ? '1' : '0');
    flash($on ? 'De tijdelijke melding staat aan.' : 'De tijdelijke melding staat uit.');
    redirect(admin_url());
}

$priceCount = (int) db_one('SELECT COUNT(*) AS n FROM prices')['n'];
$openDays = array_column(db_all("SELECT status FROM opening_hours WHERE status <> 'closed'"), 'status');

$adminTitle = 'Overzicht';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <h1>Welkom terug</h1>
    <a class="who" href="<?= e(admin_url('account.php')) ?>">Ingelogd als <?= e(user_name($user)) ?></a>
</header>

<div class="page-body">
    <?php show_messages(); ?>

    <!-- Computer -->
    <section class="only-desktop">
        <h2>Snel aanpassen</h2>
        <div class="cards">
            <a class="card" href="<?= e(admin_url('prices.php')) ?>"><strong>Prijzen</strong><span>Tarieven en de 'vanaf'-prijs op home</span></a>
            <a class="card" href="<?= e(admin_url('settings.php#openingstijden')) ?>"><strong>Openingstijden</strong><span>Open, gesloten of alleen op afspraak</span></a>
            <a class="card" href="<?= e(admin_url('settings.php#melding')) ?>"><strong>Tijdelijke melding</strong><span>Een balk bovenaan, bijv. 'Gesloten 24–26 dec'</span></a>
            <a class="card" href="<?= e(admin_url('photos.php')) ?>"><strong>Foto toevoegen</strong><span>Uploaden en op een pagina zetten</span></a>
        </div>
    </section>

    <section class="only-desktop">
        <h2>Pagina's</h2>
        <?php require __DIR__ . '/_pages-table.php'; ?>
    </section>

    <!-- Telefoon: snel iets aanpassen vanuit de werkplaats -->
    <form method="post" class="notice-card only-phone" autocomplete="off">
        <?= csrf_field() ?>
        <label class="check">
            <input type="checkbox" name="notice_active" value="1" data-autosubmit<?= setting('notice_active') === '1' ? ' checked' : '' ?>>
            Tijdelijke melding aan
        </label>
        <p><?= setting('notice_nl') !== '' ? '"' . e(setting('notice_nl')) . '"' : 'Er is nog geen melding ingevuld.' ?></p>
        <a href="<?= e(admin_url('settings.php#melding')) ?>">Melding aanpassen</a>
    </form>

    <nav class="tiles only-phone" aria-label="Snel aanpassen">
        <a class="tile" href="<?= e(admin_url('prices.php')) ?>">Prijzen<span><?= $priceCount === 1 ? '1 regel' : $priceCount . ' regels' ?></span></a>
        <a class="tile" href="<?= e(admin_url('settings.php#openingstijden')) ?>">Openingstijden<span><?= match (array_unique($openDays)) {
            []              => 'Gesloten',
            ['appointment'] => 'Op afspraak',
            default         => count($openDays) . (count($openDays) === 1 ? ' dag open' : ' dagen open'),
        } ?></span></a>
        <a class="tile" href="<?= e(admin_url('photos.php')) ?>">Foto toevoegen<span>Met camera</span></a>
        <a class="tile" href="<?= e(admin_url('pages.php')) ?>">Pagina's<span><?= count(PAGE_NAMES) ?></span></a>
        <a class="tile" href="<?= e(admin_url('settings.php#contact')) ?>">Contactgegevens</a>
    </nav>
</div>

<footer class="phone-foot only-phone">
    <a href="<?= e(url('nl/')) ?>" target="_blank" rel="noopener">Bekijk website</a>
    <form method="post" action="<?= e(admin_url('logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="link">Uitloggen</button>
    </form>
</footer>
<?php require __DIR__ . '/_footer.php'; ?>
