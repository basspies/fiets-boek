<?php
declare(strict_types=1);

// Maakt de database-tabellen, vult de startinhoud en maakt een admin-account.
// Gebruik (in de terminal, in de projectmap):
//   php setup.php --email=naam@voorbeeld.nl --password=geheim12345 --name=Evan
// Je kunt het script opnieuw draaien: bestaande inhoud blijft staan,
// alleen het wachtwoord (en de naam) van het opgegeven account wordt bijgewerkt.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/schema.php';

$args = getopt('', ['email:', 'password:', 'name:']);
$email = trim($args['email'] ?? '');
$password = (string) ($args['password'] ?? '');
$name = trim($args['name'] ?? '');

if ($email === '' || $password === '') {
    fwrite(STDERR, "Gebruik: php setup.php --email=naam@voorbeeld.nl --password=wachtwoord\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
    fwrite(STDERR, "Geef een geldig e-mailadres en een wachtwoord van minimaal 10 tekens.\n");
    exit(1);
}

$driver = $GLOBALS['config']['db']['driver'] ?? 'mysql';

// Bij MySQL: de database zelf aanmaken als die nog niet bestaat.
if ($driver === 'mysql') {
    $c = $GLOBALS['config']['db'];
    if (!preg_match('/^[A-Za-z0-9_]+$/', $c['name'])) {
        fwrite(STDERR, "De databasenaam in config.php mag alleen letters, cijfers en _ bevatten.\n");
        exit(1);
    }
    $server = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']), $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database `{$c['name']}` klaar.\n";
}

// De tabellen en de startinhoud (zie includes/schema.php).
update_database();
echo "Tabellen en startinhoud klaar.\n";

// ---------- Admin-account ----------

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = db_one('SELECT id, name FROM users WHERE email = ?', [$email]);
if ($existing) {
    db_run('UPDATE users SET password_hash = ?, name = ? WHERE id = ?', [$hash, $name ?: $existing['name'], $existing['id']]);
    echo "Account bijgewerkt: $email\n";
} else {
    db_run('INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)', [$name, $email, $hash, date('Y-m-d H:i:s')]);
    echo "Admin-account aangemaakt: $email\n";
}

echo "Klaar.\n";
