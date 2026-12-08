<?php
declare(strict_types=1);

// Website: /nl/diensten, /en/services enz. (zie includes/routes.php).
require __DIR__ . '/includes/bootstrap.php';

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
}

$page = $key ? get_page($key) : null;
if (!$page) {
    http_response_code(404);
    $key = null;
}

require ROOT . '/templates/layout.php';
