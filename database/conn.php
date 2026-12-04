<?php
// Databaseverbinding als $conn.
// De instellingen komen uit config.php (via includes/bootstrap.php en db()),
// zodat er maar één plek is waar de databasegegevens staan.

if (!function_exists('db')) {
    require_once dirname(__DIR__) . '/includes/bootstrap.php';
}

try {
    $conn = db();
} catch (PDOException $e) {
    // Verbinding mislukt: stoppen met een foutmelding (details alleen in debug-modus).
    http_response_code(500);
    exit('DB-verbinding mislukt' . (!empty($GLOBALS['config']['debug']) ? ': ' . $e->getMessage() : ''));
}
