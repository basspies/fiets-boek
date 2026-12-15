<?php
declare(strict_types=1);

// Alle tabellen van de database op één plek.
//
// update_database() maakt tabellen en kolommen aan die nog ontbreken. Wat er al staat, blijft staan.
// Het CMS doet dit vanzelf zodra DB_VERSION hoger is dan het nummer in de database.
// Een tabel of kolom erbij? Zet hem in TABLES en verhoog DB_VERSION.

const DB_VERSION = 2;

const TABLES = [
    // Accounts voor het CMS
    'users' => [
        'id'            => 'ID',
        'name'          => "VARCHAR(100) NOT NULL DEFAULT ''",
        'email'         => 'VARCHAR(190) NOT NULL UNIQUE',
        'password_hash' => 'VARCHAR(255) NOT NULL',
        'created_at'    => 'DATETIME NOT NULL',
    ],

    // Eén rij per pagina van de website
    'pages' => [
        'id'           => 'ID',
        'page_key'     => 'VARCHAR(50) NOT NULL UNIQUE',
        'title_nl'     => "VARCHAR(200) NOT NULL DEFAULT ''",
        'title_en'     => "VARCHAR(200) NOT NULL DEFAULT ''",
        'intro_nl'     => 'TEXT',
        'intro_en'     => 'TEXT',
        'body_nl'      => 'TEXT',       // de blokken als tekst, dit toont de website
        'body_en'      => 'TEXT',
        'seo_title_nl' => "VARCHAR(200) NOT NULL DEFAULT ''",
        'seo_title_en' => "VARCHAR(200) NOT NULL DEFAULT ''",
        'meta_nl'      => "VARCHAR(300) NOT NULL DEFAULT ''",
        'meta_en'      => "VARCHAR(300) NOT NULL DEFAULT ''",
        'image'        => 'VARCHAR(255) NULL',
        'blocks'       => 'MEDIUMTEXT', // de blokken zoals de editor ze gebruikt (JSON)
        'draft'        => 'MEDIUMTEXT', // wijzigingen die nog niet gepubliceerd zijn (JSON)
        'updated_at'   => 'DATETIME NOT NULL',
        'updated_by'   => 'INT NULL',
    ],

    // Oude versies van pagina's, voor "Vorige versie terugzetten"
    'page_versions' => [
        'id'         => 'ID',
        'page_key'   => 'VARCHAR(50) NOT NULL',
        'content'    => 'MEDIUMTEXT NOT NULL',
        'user_id'    => 'INT NULL',
        'created_at' => 'DATETIME NOT NULL',
    ],

    // Foto's in de map uploads
    'photos' => [
        'id'         => 'ID',
        'file'       => 'VARCHAR(100) NOT NULL UNIQUE',
        'alt_nl'     => "VARCHAR(200) NOT NULL DEFAULT ''",
        'alt_en'     => "VARCHAR(200) NOT NULL DEFAULT ''",
        'created_at' => 'DATETIME NOT NULL',
    ],

    'services' => [
        'id'         => 'ID',
        'title_nl'   => "VARCHAR(200) NOT NULL DEFAULT ''",
        'title_en'   => "VARCHAR(200) NOT NULL DEFAULT ''",
        'text_nl'    => 'TEXT',
        'text_en'    => 'TEXT',
        'sort_order' => 'INT NOT NULL DEFAULT 0',
        'active'     => 'TINYINT NOT NULL DEFAULT 1',
    ],

    'price_groups' => [
        'id'         => 'ID',
        'name_nl'    => "VARCHAR(100) NOT NULL DEFAULT ''",
        'name_en'    => "VARCHAR(100) NOT NULL DEFAULT ''",
        'sort_order' => 'INT NOT NULL DEFAULT 0',
    ],

    'prices' => [
        'id'         => 'ID',
        'group_id'   => 'INT NULL',
        'title_nl'   => "VARCHAR(200) NOT NULL DEFAULT ''",
        'title_en'   => "VARCHAR(200) NOT NULL DEFAULT ''",
        'text_nl'    => 'TEXT',
        'text_en'    => 'TEXT',
        'price'      => "VARCHAR(50) NOT NULL DEFAULT ''",
        'sort_order' => 'INT NOT NULL DEFAULT 0',
        'active'     => 'TINYINT NOT NULL DEFAULT 1',
    ],

    'opening_hours' => [
        'day'       => 'INT NOT NULL PRIMARY KEY',              // 1 = maandag … 7 = zondag
        'status'    => "VARCHAR(20) NOT NULL DEFAULT 'closed'", // open, appointment (op afspraak) of closed
        'time_from' => "VARCHAR(5) NOT NULL DEFAULT ''",
        'time_to'   => "VARCHAR(5) NOT NULL DEFAULT ''",
    ],

    'settings' => [
        'setting_key' => 'VARCHAR(50) NOT NULL PRIMARY KEY',
        'value'       => 'TEXT',
    ],

    // Mislukte inlogpogingen, om raden van wachtwoorden te blokkeren
    'login_attempts' => [
        'id'           => 'ID',
        'ip'           => 'VARCHAR(45) NOT NULL',
        'attempted_at' => 'DATETIME NOT NULL',
    ],

    // Links voor "wachtwoord vergeten" (alleen de hash van de code wordt opgeslagen)
    'password_resets' => [
        'id'         => 'ID',
        'user_id'    => 'INT NOT NULL',
        'token_hash' => 'CHAR(64) NOT NULL UNIQUE',
        'expires_at' => 'DATETIME NOT NULL',
        'used_at'    => 'DATETIME NULL',
        'created_at' => 'DATETIME NOT NULL',
    ],
];

function update_database(): void
{
    create_tables();

    db()->beginTransaction();
    add_start_content();
    save_setting('db_version', (string) DB_VERSION);
    db()->commit();
}

function create_tables(): void
{
    $sqlite = ($GLOBALS['config']['db']['driver'] ?? 'mysql') === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $end = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    foreach (TABLES as $table => $columns) {
        $lines = [];
        foreach ($columns as $name => $type) {
            $lines[$name] = $name . ' ' . ($type === 'ID' ? $id : $type);
        }
        db()->exec("CREATE TABLE IF NOT EXISTS $table (" . implode(', ', $lines) . ")$end");

        // Bestond de tabel al? Dan de kolommen toevoegen die er nog niet in staan.
        $existing = $sqlite
            ? array_column(db_all("PRAGMA table_info($table)"), 'name')
            : array_column(db_all("SHOW COLUMNS FROM $table"), 'Field');
        foreach (array_diff_key($lines, array_flip($existing)) as $line) {
            db()->exec("ALTER TABLE $table ADD COLUMN $line");
        }
    }
}

// Vult lege tabellen met de startinhoud uit database/seed.php.
// Draait ook als de database al in gebruik is: bestaande teksten en instellingen blijven dan gewoon staan.
function add_start_content(): void
{
    $seed = require ROOT . '/database/seed.php';
    $now = date('Y-m-d H:i:s');

    if (db_one('SELECT id FROM pages') === null) {
        foreach ($seed['pages'] as $key => $p) {
            db_run(
                'INSERT INTO pages (page_key, title_nl, title_en, intro_nl, intro_en, body_nl, body_en, meta_nl, meta_en, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$key, $p['title_nl'], $p['title_en'], $p['intro_nl'], $p['intro_en'], $p['body_nl'], $p['body_en'], $p['meta_nl'], $p['meta_en'], $now]
            );
        }
        foreach ($seed['services'] as $i => [$titleNl, $titleEn, $textNl, $textEn]) {
            db_run(
                'INSERT INTO services (title_nl, title_en, text_nl, text_en, sort_order) VALUES (?, ?, ?, ?, ?)',
                [$titleNl, $titleEn, $textNl, $textEn, ($i + 1) * 10]
            );
        }
    }

    // Prijzen staan in groepen. Prijzen van vóór de groepen houden hun bedrag en krijgen alleen een groep.
    if (db_one('SELECT id FROM price_groups') === null) {
        $sort = 0;
        foreach ($seed['price_groups'] as $i => [$nameNl, $nameEn, $rows]) {
            db_run('INSERT INTO price_groups (name_nl, name_en, sort_order) VALUES (?, ?, ?)', [$nameNl, $nameEn, ($i + 1) * 10]);
            $groupId = (int) db()->lastInsertId();

            foreach ($rows as $row) {
                [$titleNl, $titleEn, $textNl, $textEn] = $row;
                $price = $row[4] ?? ''; // geen prijs = "Op aanvraag" op de website
                $sort += 10;
                $existing = db_one('SELECT id FROM prices WHERE title_nl = ?', [$titleNl]);
                if ($existing) {
                    db_run('UPDATE prices SET group_id = ?, sort_order = ? WHERE id = ?', [$groupId, $sort, $existing['id']]);
                } else {
                    db_run(
                        'INSERT INTO prices (group_id, title_nl, title_en, text_nl, text_en, price, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$groupId, $titleNl, $titleEn, $textNl, $textEn, $price, $sort]
                    );
                }
            }
        }
        $firstGroup = (int) db_one('SELECT MIN(id) AS id FROM price_groups')['id'];
        db_run('UPDATE prices SET group_id = ? WHERE group_id IS NULL', [$firstGroup]);
    }

    // Instellingen die er nog niet zijn. Op de homepagina komt standaard de eerste prijs.
    $seed['settings']['home_price'] = (string) (db_one('SELECT id FROM prices ORDER BY sort_order, id')['id'] ?? '');
    foreach ($seed['settings'] as $key => $value) {
        if (db_one('SELECT setting_key FROM settings WHERE setting_key = ?', [$key]) === null) {
            save_setting($key, $value);
        }
    }

    // Openingstijden stonden eerst als tekst in de instellingen ("Dinsdag: 09.00 – 17.00").
    if (db_one('SELECT day FROM opening_hours') === null) {
        $lines = preg_split('/\r\n|\r|\n/', setting('opening_hours_nl')) ?: [];
        foreach (DAYS['nl'] as $day => $name) {
            $line = implode(' ', array_filter($lines, fn ($line) => stripos($line, $name) === 0));
            preg_match_all('/(\d{1,2})[.:](\d{2})/', $line, $times, PREG_SET_ORDER);
            $times = array_map(fn ($time) => sprintf('%02d:%s', $time[1], $time[2]), $times);
            $status = count($times) < 2 ? 'closed' : (stripos($line, 'afspraak') !== false ? 'appointment' : 'open');
            db_run(
                'INSERT INTO opening_hours (day, status, time_from, time_to) VALUES (?, ?, ?, ?)',
                [$day, $status, $times[0] ?? '', $times[1] ?? '']
            );
        }
    }

    // Foto's die al op een pagina staan, ook in de fotolijst zetten.
    foreach (db_all("SELECT image FROM pages WHERE image <> ''") as $page) {
        if (db_one('SELECT id FROM photos WHERE file = ?', [$page['image']]) === null) {
            db_run('INSERT INTO photos (file, created_at) VALUES (?, ?)', [$page['image'], $now]);
        }
    }
}
