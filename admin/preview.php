<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require __DIR__ . '/_content.php';
require_login();

// Voorbeeld: de pagina met de opmaak van de website, maar met de tekst die nog niet gepubliceerd is.
$key = clean($_GET['key'] ?? '', 50);
$page = isset(PAGE_NAMES[$key]) ? get_page($key) : null;
if ($page === null) {
    http_response_code(404);
    exit('Pagina niet gevonden.');
}

$draft = page_draft($page);
if ($draft !== null) {
    $page = array_merge($page, content_columns($draft));
}
set_lang(active_lang());

ob_start();
require ROOT . '/templates/layout.php';
$html = (string) ob_get_clean();

// Balk bovenaan, zodat je ziet dat dit niet de echte website is.
$back = admin_url('page.php?key=' . urlencode($key) . '&lang=' . lang());
$bar = '<p style="position: sticky; top: 0; z-index: 1000; margin: 0; padding: 12px 16px; background: #000; color: #fff; text-align: center; font-size: 15px">'
    . ($draft === null ? 'Voorbeeld: zo staat de pagina nu op de website.' : 'Voorbeeld: dit staat nog niet op de website.')
    . ' <a href="' . e($back) . '" style="color: #fff; font-weight: 600">Terug naar bewerken</a></p>';
echo preg_replace_callback('/<body[^>]*>/', fn (array $match): string => $match[0] . $bar, $html, 1);
