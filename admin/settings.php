<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$user = require_login();

const DAY_STATUSES = ['appointment' => 'Op afspraak', 'open' => 'Open', 'closed' => 'Gesloten'];

// De instellingen op dit scherm, met hun maximale lengte.
const SETTING_FIELDS = [
    'notice_nl' => 300, 'notice_en' => 300, 'notice_from' => 10, 'notice_until' => 10,
    'phone' => 30, 'whatsapp' => 30, 'email' => 190, 'contact_bar_nl' => 100, 'contact_bar_en' => 100,
    'address_line1' => 100, 'address_line2' => 100,
];

$errors = [];
$values = ['notice_active' => setting('notice_active')];
foreach (SETTING_FIELDS as $key => $max) {
    $values[$key] = setting($key);
}
$days = array_column(db_all('SELECT * FROM opening_hours ORDER BY day'), null, 'day');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Tijdelijke melding
    $values['notice_active'] = isset($_POST['notice_active']) ? '1' : '0';
    foreach (SETTING_FIELDS as $key => $max) {
        $values[$key] = post($key, $max);
    }
    if ($values['notice_active'] === '1' && $values['notice_nl'] === '') {
        $errors[] = 'Vul in wat er in de tijdelijke melding moet staan, of zet de melding uit.';
    }
    if ($values['notice_until'] !== '' && $values['notice_until'] < $values['notice_from']) {
        $errors[] = 'De melding stopt eerder dan hij begint. Kijk de datums na.';
    }

    // Contactgegevens
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Vul een geldig e-mailadres in.';
    }
    if (strlen(intl_number($values['phone'])) < 10) {
        $errors[] = 'Het telefoonnummer lijkt niet te kloppen.';
    }
    if ($values['whatsapp'] !== '' && strlen(intl_number($values['whatsapp'])) < 10) {
        $errors[] = 'Het WhatsApp-nummer lijkt niet te kloppen.';
    }

    // Openingstijden
    $posted = post_rows('days');
    foreach (DAYS['nl'] as $day => $name) {
        $status = clean($posted[$day]['status'] ?? '', 20);
        $days[$day] = [
            'day'       => $day,
            'status'    => isset(DAY_STATUSES[$status]) ? $status : 'closed',
            'time_from' => clean($posted[$day]['time_from'] ?? '', 5),
            'time_to'   => clean($posted[$day]['time_to'] ?? '', 5),
        ];
        $validTimes = preg_match('/^\d\d:\d\d-\d\d:\d\d$/', $days[$day]['time_from'] . '-' . $days[$day]['time_to'])
            && $days[$day]['time_from'] < $days[$day]['time_to'];
        if ($days[$day]['status'] !== 'closed' && !$validTimes) {
            $errors[] = "$name: vul een begintijd en een latere eindtijd in.";
        }
    }

    if ($errors === []) {
        db()->beginTransaction();
        foreach ($values as $key => $value) {
            save_setting($key, $value);
        }
        foreach ($days as $row) {
            db_run(
                'REPLACE INTO opening_hours (day, status, time_from, time_to) VALUES (?, ?, ?, ?)',
                [$row['day'], $row['status'], $row['time_from'], $row['time_to']]
            );
        }
        // De website toont de openingstijden als tekst, met één regel per dag.
        foreach (LANGS as $l) {
            $lines = array_map(fn ($row) => DAYS[$l][$row['day']] . ': ' . opening_text($row, $l), $days);
            save_setting("opening_hours_$l", implode("\n", $lines));
        }
        db_run("UPDATE pages SET updated_at = ?, updated_by = ? WHERE page_key = 'contact'", [date('Y-m-d H:i:s'), $user['id']]);
        db()->commit();

        flash('Opgeslagen. De website is bijgewerkt.');
        redirect(admin_url('settings.php'));
    }
}

// Een gewoon invoerveld met een label erboven.
function setting_field(string $label, string $key, array $values, string $attributes = ''): void
{
    echo '<label class="field"><span class="lbl">' . e($label) . '</span>'
        . '<input class="in" name="' . $key . '" value="' . e($values[$key]) . '" maxlength="' . SETTING_FIELDS[$key] . '" ' . $attributes . '></label>';
}

$adminTitle = 'Gegevens en openingstijden';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <h1>Gegevens en openingstijden</h1>
    <span class="note" data-changed hidden>Wijzigingen nog niet opgeslagen</span>
    <div class="buttons">
        <button form="settings" class="btn solid">Opslaan</button>
    </div>
</header>

<form method="post" action="<?= e(admin_url('settings.php')) ?>" id="settings" class="page-body narrow" autocomplete="off" data-warn<?= $errors === [] ? '' : ' data-dirty' ?>>
    <?= csrf_field() ?>
    <?php show_messages($errors); ?>

    <section class="group group-notice" id="melding">
        <div class="group-head">
            <h2>Tijdelijke melding</h2>
            <span class="note">Verschijnt als balk bovenaan de website</span>
        </div>
        <label class="check">
            <input type="checkbox" name="notice_active" value="1"<?= $values['notice_active'] === '1' ? ' checked' : '' ?>> Melding tonen op de website
        </label>
        <?php if ($errors === [] && setting('notice_active') === '1' && notice() === ''): ?>
            <p class="note"><b>Let op:</b> vandaag valt buiten de datums hieronder, dus de melding is nu niet te zien.</p>
        <?php endif; ?>
        <?php setting_field('Tekst', 'notice_nl', $values); ?>
        <?php setting_field('Tekst in het Engels', 'notice_en', $values); ?>
        <div class="fields two">
            <?php setting_field('Tonen vanaf', 'notice_from', $values, 'type="date"'); ?>
            <?php setting_field('Tonen tot en met', 'notice_until', $values, 'type="date"'); ?>
        </div>
    </section>

    <section class="group" id="contact">
        <div class="group-head">
            <h2>Contactgegevens</h2>
            <span class="note">Eén keer invullen: komt overal op de website</span>
        </div>
        <div class="fields two">
            <?php setting_field('Telefoon', 'phone', $values, 'type="tel" required'); ?>
            <?php setting_field('WhatsApp-nummer', 'whatsapp', $values, 'type="tel"'); ?>
            <?php setting_field('E-mail', 'email', $values, 'type="email" required'); ?>
            <?php setting_field('Tekst in de contactbalk', 'contact_bar_nl', $values); ?>
            <?php setting_field('Adres', 'address_line1', $values, 'required'); ?>
            <?php setting_field('Postcode en plaats', 'address_line2', $values, 'required'); ?>
            <?php setting_field('Tekst in de contactbalk (Engels)', 'contact_bar_en', $values); ?>
        </div>
    </section>

    <section class="group" id="openingstijden">
        <h2>Openingstijden</h2>
        <div class="day head" aria-hidden="true"><span>Dag</span><span>Status</span><span>Van</span><span></span><span>Tot</span></div>
        <?php foreach (DAYS['nl'] as $day => $name): ?>
            <?php $row = $days[$day] ?? ['status' => 'closed', 'time_from' => '', 'time_to' => '']; ?>
            <div class="day" data-status="<?= e($row['status']) ?>">
                <strong><?= e($name) ?></strong>
                <select class="in" name="days[<?= $day ?>][status]" aria-label="<?= e($name) ?>: status" data-day-status>
                    <?php foreach (DAY_STATUSES as $status => $label): ?>
                        <option value="<?= $status ?>"<?= $status === $row['status'] ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <input class="in" type="time" name="days[<?= $day ?>][time_from]" value="<?= e($row['time_from']) ?>" aria-label="<?= e($name) ?>: van" data-default="09:00">
                <span class="dash" aria-hidden="true">–</span>
                <input class="in" type="time" name="days[<?= $day ?>][time_to]" value="<?= e($row['time_to']) ?>" aria-label="<?= e($name) ?>: tot" data-default="17:00">
                <span class="closed">Gesloten</span>
            </div>
        <?php endforeach; ?>
    </section>

    <p class="note">De titel en tekst van de contactpagina pas je aan bij <a href="<?= e(admin_url('page.php?key=contact')) ?>">de pagina Contact</a>.</p>
</form>
<?php require __DIR__ . '/_footer.php'; ?>
