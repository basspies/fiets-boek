<?php
declare(strict_types=1);

// Wordt bovenaan elke admin-pagina geladen: sessie, login-check, CSRF-beveiliging.

require dirname(__DIR__) . '/includes/bootstrap.php';
require ROOT . '/includes/schema.php';

// Nieuwe versie van het CMS binnengehaald? Dan eerst de database bijwerken.
if ((int) setting('db_version') < DB_VERSION) {
    update_database();
}

const SESSION_TIMEOUT = 2 * 60 * 60; // 2 uur niets gedaan = opnieuw inloggen

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('bfg_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE . '/admin',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start(['gc_maxlifetime' => SESSION_TIMEOUT]); // anders ruimt PHP de sessie al na 24 minuten op

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    if (time() - ($_SESSION['last_active'] ?? 0) > SESSION_TIMEOUT) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['last_active'] = time();
    return db_one('SELECT id, name, email FROM users WHERE id = ?', [$_SESSION['user_id']]);
}

// De naam van een gebruiker, of het e-mailadres als er nog geen naam is ingevuld.
function user_name(?array $user): string
{
    return ($user['name'] ?? '') ?: ($user['email'] ?? 'onbekend');
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect(admin_url('login.php'));
    }
    return $user;
}

// ---------- CSRF: elk formulier krijgt een geheime code die bij het opslaan wordt gecontroleerd ----------

function csrf_token(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = post('csrf', 64);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Ongeldig formulier. Ga terug, ververs de pagina en probeer het opnieuw.');
    }
}

// ---------- Meldingen ("Opgeslagen") die na een redirect één keer getoond worden ----------

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// Toont de meldingen en foutmeldingen bovenaan een scherm.
function show_messages(array $errors = []): void
{
    foreach (take_flashes() as $flash) {
        echo '<p class="flash flash-' . e($flash['type']) . '" role="status">' . e($flash['message']) . "</p>\n";
    }
    foreach ($errors as $error) {
        echo '<p class="flash flash-error" role="alert">' . e($error) . "</p>\n";
    }
}

// ---------- Waarden uit formulieren ----------

// Maakt een ingevulde tekst netjes: geen ongeldige tekens, geen spaties eromheen en niet te lang.
function clean(mixed $value, int $max = 10000): string
{
    // Ongeldige tekens (geen UTF-8) weghalen, anders weigert MySQL de hele opslag.
    $value = is_string($value) ? mb_scrub($value, 'UTF-8') : '';
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    return mb_substr(trim($value), 0, $max);
}

// Waarde uit een POST-formulier.
function post(string $key, int $max = 10000): string
{
    return clean($_POST[$key] ?? '', $max);
}

// Lijst uit een POST-formulier, bijv. rows[12][price] en rows[13][price]. Altijd een lijst met rijen.
function post_rows(string $key): array
{
    $rows = $_POST[$key] ?? [];
    return is_array($rows) ? array_filter($rows, 'is_array') : [];
}

// Nummers van regels die in het formulier zijn weggehaald (zie data-deleted in assets/js/admin.js).
function post_ids(string $key): array
{
    $ids = $_POST[$key] ?? [];
    return is_array($ids) ? array_filter(array_map('intval', $ids)) : [];
}

// Werkt een bestaande rij bij (als $id een nummer is) of voegt een nieuwe toe. Geeft het nummer van de rij.
// De namen van de tabel en kolommen komen altijd uit de code, nooit uit een formulier.
function save_row(string $table, int|string $id, array $columns): int
{
    $names = array_keys($columns);
    $values = array_values($columns);

    if (is_int($id)) {
        db_run("UPDATE $table SET " . implode(' = ?, ', $names) . ' = ? WHERE id = ?', [...$values, $id]);
        return $id;
    }
    $marks = implode(', ', array_fill(0, count($names), '?'));
    db_run("INSERT INTO $table (" . implode(', ', $names) . ") VALUES ($marks)", $values);
    return (int) db()->lastInsertId();
}

// ---------- Foto's ----------

const UPLOAD_MAX_BYTES = 8 * 1024 * 1024;
const UPLOAD_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// Slaat een geüploade foto op in /uploads en in de tabel photos.
// Gooit een foutmelding als het bestand niet mag.
function add_photo(?array $file): array
{
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Kies eerst een foto.');
    }
    $tooBig = [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE];
    if (in_array($file['error'], $tooBig, true) || $file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('De foto is te groot. Maak hem kleiner en probeer het opnieuw.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Het uploaden is mislukt. Probeer het opnieuw.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Alleen JPG-, PNG- of WebP-foto\'s zijn toegestaan.');
    }

    $name = bin2hex(random_bytes(12)) . '.' . UPLOAD_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], ROOT . '/uploads/' . $name)) {
        throw new RuntimeException('De foto kon niet worden opgeslagen.');
    }

    db_run('INSERT INTO photos (file, created_at) VALUES (?, ?)', [$name, date('Y-m-d H:i:s')]);
    return ['id' => (int) db()->lastInsertId(), 'file' => $name, 'url' => upload_url($name)];
}

function delete_upload(string $name): void
{
    $path = ROOT . '/uploads/' . basename($name);
    if (is_file($path)) {
        unlink($path);
    }
}

function all_photos(): array
{
    return db_all('SELECT * FROM photos ORDER BY id DESC');
}

// Op welke pagina's staat deze foto? Kijkt ook in wijzigingen die nog niet gepubliceerd zijn.
function photo_pages(string $file): array
{
    $names = [];
    foreach (db_all('SELECT page_key, image, blocks, draft FROM pages') as $page) {
        if (str_contains($page['image'] . $page['blocks'] . $page['draft'], $file)) {
            $names[$page['page_key']] = PAGE_NAMES[$page['page_key']] ?? $page['page_key'];
        }
    }
    return $names;
}

// Knop om foto's te kiezen. Het script verkleint ze eerst, zodat ook grote foto's van een telefoon passen,
// en stuurt ze daarna naar photos.php. Met $camera opent op een telefoon meteen de camera.
function upload_button(string $label, bool $camera = false): void
{
    echo '<label class="photo-add' . ($camera ? ' photo-add-camera' : '') . '">' . e($label)
        . '<input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp"' . ($camera ? ' capture="environment"' : ' multiple')
        . ' data-upload="' . e(admin_url('photos.php')) . '" data-csrf="' . e(csrf_token()) . '"></label>';
}

// ---------- Weergave ----------

// 8 december 2026 (of met tijd: 8 december 2026, 10:15)
function nl_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '';
    }
    $months = [1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
    $time = strtotime($date);
    return date('j', $time) . ' ' . $months[(int) date('n', $time)] . date($withTime ? ' Y, H:i' : ' Y', $time);
}

// De taal van het tabje dat open staat (Nederlands of English).
function active_lang(): string
{
    $lang = $_POST['lang'] ?? $_GET['lang'] ?? 'nl';
    return in_array($lang, LANGS, true) ? $lang : 'nl';
}

// De tabjes Nederlands en English. Velden met class only-nl of only-en horen bij één van de twee.
function lang_tabs(): void
{
    echo '<div class="tabs" role="tablist" aria-label="Taal">';
    foreach (['nl' => 'Nederlands', 'en' => 'English'] as $lang => $label) {
        $selected = $lang === active_lang() ? 'true' : 'false';
        echo '<button type="button" class="tab" role="tab" data-lang="' . $lang . '" aria-selected="' . $selected . '">' . $label . '</button>';
    }
    echo "</div>\n";
}

// Pictogrammen uit het ontwerp.
const ICONS = [
    'trash' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg>',
    'grip'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>',
    'menu'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
];

// De knopjes omhoog, omlaag en verwijderen bij een blok of groep.
function item_tools(string $what): string
{
    return '<span class="tools">'
        . '<button type="button" class="tool" data-move="up" aria-label="' . e($what) . ' omhoog">↑</button>'
        . '<button type="button" class="tool" data-move="down" aria-label="' . e($what) . ' omlaag">↓</button>'
        . '<button type="button" class="tool" data-remove aria-label="' . e($what) . ' verwijderen">' . ICONS['trash'] . '</button>'
        . '</span>';
}

// ---------- Pagina's ----------

const PAGE_NAMES = [
    'home'     => 'Home',
    'diensten' => 'Diensten',
    'prijzen'  => 'Prijzen',
    'merken'   => 'Merken',
    'service'  => 'Haal- en brengservice',
    'over-ons' => 'Over ons',
    'contact'  => 'Contact',
];

// ---------- Wachtwoord vergeten ----------

const RESET_MINUTES = 60;        // zo lang is een resetlink geldig
const RESET_COOLDOWN_MINUTES = 5; // niet vaker dan één mail per 5 minuten per account

// Maakt de tabel aan als die nog niet bestaat (zodat je setup.php niet opnieuw hoeft te draaien).
function ensure_password_resets_table(): void
{
    $sqlite = ($GLOBALS['config']['db']['driver'] ?? 'mysql') === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $end = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id $id,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at DATETIME NOT NULL
    )$end");
}

// Volledige URL (met https://domein) voor links in e-mails.
// Op de live server 'site_url' in config.php invullen, bijv. 'https://bakfietsgarage.nl'.
function absolute_url(string $path): string
{
    $site = rtrim((string) ($GLOBALS['config']['site_url'] ?? ''), '/');
    if ($site === '') {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $site = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $site . $path;
}

// 'log' = mail niet versturen maar in database/mail.log zetten (lokaal ontwikkelen).
// 'mail' = versturen met PHP mail() (op de hosting).
function mail_method(): string
{
    $method = $GLOBALS['config']['mail']['method'] ?? null;
    if ($method === null) {
        $method = !empty($GLOBALS['config']['debug']) ? 'log' : 'mail';
    }
    return $method === 'mail' ? 'mail' : 'log';
}

function send_mail(string $to, string $subject, string $body): bool
{
    if (mail_method() === 'log') {
        $entry = '[' . date('Y-m-d H:i:s') . "] Aan: $to\nOnderwerp: $subject\n\n$body\n" . str_repeat('-', 60) . "\n";
        return file_put_contents(ROOT . '/database/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    }

    $from = (string) ($GLOBALS['config']['mail']['from'] ?? 'no-reply@bakfietsgarage.nl');
    $headers = [
        'From' => 'Bakfietsgarage Amersfoort <' . $from . '>',
        'Content-Type' => 'text/plain; charset=UTF-8',
    ];
    return mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, $headers);
}

// Zoekt een geldige (niet verlopen, niet gebruikte) resetaanvraag bij een token uit de link.
function find_password_reset(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    return db_one(
        'SELECT r.id, r.user_id, u.email FROM password_resets r
         JOIN users u ON u.id = r.user_id
         WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ?',
        [hash('sha256', $token), date('Y-m-d H:i:s')]
    );
}
