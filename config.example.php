<?php
// Kopieer dit bestand naar config.php en vul je eigen gegevens in.
// config.php staat in .gitignore en komt dus niet in Git.

return [
    'db' => [
        // 'sqlite' = lokaal ontwikkelen, geen databaseserver nodig.
        // 'mysql'  = op de hosting.
        'driver' => 'sqlite',
        'path'   => __DIR__ . '/database/bakfietsgarage.sqlite',

        // Alleen nodig bij driver 'mysql':
        // Met de Docker AMP-stack: PHP in Docker gebruikt 'mysql_db', PHP op je laptop 127.0.0.1.
        // Op de hosting: vul hier de host van de hosting in.
        'host' => is_file('/.dockerenv') ? 'mysql_db' : '127.0.0.1',
        'port' => 3306,
        'name' => 'bakfietsgarage',
        'user' => 'root',
        'pass' => '',
    ],

    // null = automatisch bepalen (werkt in XAMPP en met php -S).
    // Op de hosting eventueel vast invullen, bijvoorbeeld ''.
    'base_url' => null,

    // Volledige adres van de site, voor links in e-mails (wachtwoord vergeten).
    // null = automatisch. Op de hosting invullen, bijv. 'https://bakfietsgarage.nl'.
    'site_url' => null,

    // E-mail: 'log' = niet versturen, maar in database/mail.log zetten (lokaal).
    //         'mail' = echt versturen met PHP mail() (hosting).
    // null = automatisch: 'log' als debug aan staat, anders 'mail'.
    'mail' => [
        'method' => null,
        'from'   => 'no-reply@bakfietsgarage.nl',
    ],

    // Op de live server op false zetten.
    'debug' => true,
];
