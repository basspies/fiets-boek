<?php
declare(strict_types=1);

// Website: one-pager op /nl/ en /en/ (zie includes/routes.php).
require __DIR__ . '/includes/bootstrap.php';
require ROOT . '/includes/schema.php';

// Nieuwe versie van het CMS binnengehaald? Dan eerst de database bijwerken (zoals admin/_init.php).
if ((int) setting('db_version') < DB_VERSION) {
    update_database();
}

$path = trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(BASE)), '/');
$parts = $path === '' ? [] : explode('/', $path, 2);

if ($parts === [] || !in_array($parts[0], LANGS, true)) {
    if ($parts === []) {
        redirect(url('nl/'));
    }
    $key = null;
} else {
    set_lang($parts[0]);
    $key = find_page_key(lang(), $parts[1] ?? '');
    // Oude losse pagina's (/nl/prijzen) blijven werken: door naar de sectie op de one-pager.
    if ($key !== null && $key !== 'home') {
        http_response_code(301);
        redirect(page_url($key));
    }
}

$page = $key ? get_page($key) : null;
if (!$page) {
    http_response_code(404);
    $key = null;
}

require ROOT . '/templates/layout.php';
