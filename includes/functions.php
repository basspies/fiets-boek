<?php
declare(strict_types=1);

// ---------- Algemeen ----------

// Tekst veilig in HTML zetten. Gebruik dit voor ALLES wat uit de database of het formulier komt.
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Bepaalt de map van de site t.o.v. de webroot, bijv. '/Web/fiets' in XAMPP of '' met php -S.
function detect_base(): string
{
    if (PHP_SAPI === 'cli') {
        return '';
    }
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(ROOT) ?: ROOT;
    if ($docRoot !== '' && stripos($root, $docRoot) === 0) {
        return rtrim(str_replace('\\', '/', substr($root, strlen($docRoot))), '/');
    }
    return '';
}

function url(string $path = ''): string
{
    return BASE . '/' . ltrim($path, '/');
}

// CSS/JS/afbeeldingen, met versienummer zodat de browser nieuwe versies laadt.
function asset(string $path): string
{
    $file = ROOT . '/' . ltrim($path, '/');
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return url($path) . $version;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

// ---------- Database ----------

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $c = $GLOBALS['config']['db'];
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['path'], null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
    }
    return $pdo;
}

// Korte helpers voor queries. Altijd met ? of :naam en een array met waarden (prepared statements).
function db_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function db_run(string $sql, array $params = []): void
{
    db()->prepare($sql)->execute($params);
}

// ---------- Taal ----------

function set_lang(string $lang): void
{
    $GLOBALS['lang'] = in_array($lang, LANGS, true) ? $lang : 'nl';
}

function lang(): string
{
    return $GLOBALS['lang'] ?? 'nl';
}

// Vaste teksten van de website (menu, knoppen) uit lang/nl.php of lang/en.php.
function t(string $key): string
{
    static $strings = [];
    $lang = lang();
    $strings[$lang] ??= require ROOT . "/lang/{$lang}.php";
    return $strings[$lang][$key] ?? $key;
}

// Haalt een veld in de huidige taal uit een databaserij, bijv. field($page, 'title') -> title_nl of title_en.
// Is de Engelse tekst leeg, dan wordt de Nederlandse getoond.
function field(array $row, string $name): string
{
    $value = (string) ($row[$name . '_' . lang()] ?? '');
    if (trim($value) === '' && lang() !== 'nl') {
        $value = (string) ($row[$name . '_nl'] ?? '');
    }
    return $value;
}

// ---------- Tekst uit het CMS ----------

// Zet tekst uit het CMS om naar veilige HTML:
//   lege regel = nieuwe alinea,  "- " = opsomming,  "## " = tussenkop,
//   **vet**,  *schuin*  en  [tekst van de link](adres).
// Foto's en knoppen uit de pagina-editor staan als [foto: …], [fotos: …] of [knop: …] op een eigen regel.
function text_to_html(string $text): string
{
    $html = '';
    $type = 'p';
    $lines = []; // regels van de alinea of opsomming waar we nu mee bezig zijn

    $close = function () use (&$html, &$type, &$lines): void {
        if ($lines !== []) {
            $html .= $type === 'ul'
                ? '<ul><li>' . implode('</li><li>', $lines) . "</li></ul>\n"
                : '<p>' . implode('<br>', $lines) . "</p>\n";
        }
        $lines = [];
    };

    foreach (preg_split('/\r\n|\r|\n/', trim($text)) ?: [] as $line) {
        $line = trim($line);

        if ($line === '') {
            $close();
        } elseif (str_starts_with($line, '## ')) {
            $close();
            $html .= '<h2>' . inline_html(substr($line, 3)) . "</h2>\n";
        } elseif (preg_match('/^\[(fotos?|knop): (.+)\]$/', $line, $match)) {
            $close();
            $html .= block_html($match[1], $match[2]);
        } else {
            $isItem = str_starts_with($line, '- ');
            if (($isItem ? 'ul' : 'p') !== $type) {
                $close();
                $type = $isItem ? 'ul' : 'p';
            }
            $lines[] = inline_html($isItem ? substr($line, 2) : $line);
        }
    }
    $close();

    return $html;
}

// Vet, schuin en links binnen een regel.
function inline_html(string $text): string
{
    $html = e($text);
    $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
    $html = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $html);

    return preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function (array $match): string {
        $url = link_url(htmlspecialchars_decode($match[2], ENT_QUOTES));
        return $url === null ? $match[0] : '<a href="' . e($url) . '">' . $match[1] . '</a>';
    }, $html);
}

// Een foto, fotocollage of knop uit de pagina-editor.
function block_html(string $type, string $value): string
{
    if ($type === 'knop') {
        [$target, $label] = array_map('trim', explode('|', $value, 2)) + ['', ''];
        $url = link_url($target);
        return $url === null || $label === ''
            ? ''
            : '<p><a class="btn btn-solid" href="' . e($url) . '">' . e($label) . "</a></p>\n";
    }

    // De style zorgt dat een collage er meteen goed uitziet. Wil je hem anders? Verplaats de style dan naar site.css.
    $collage = $type === 'fotos';
    $style = $collage ? ' style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover"' : '';
    $images = '';
    foreach (array_map('trim', explode(',', $value)) as $file) {
        $images .= '<img src="' . e(upload_url($file)) . '" alt="' . e(photo_alt($file)) . '" loading="lazy"' . $style . '>';
    }
    return $collage
        ? '<div class="fotocollage" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr)); gap: 12px">' . $images . "</div>\n"
        : "<figure class=\"foto\">$images</figure>\n";
}

// Het adres achter een link of knop uit het CMS: een eigen pagina (bijv. 'contact'),
// 'whatsapp', 'bellen', 'mail' of een webadres. Geeft null als het geen veilig adres is.
function link_url(string $target): ?string
{
    if (isset(PAGES[$target])) {
        return page_url($target);
    }
    return match (true) {
        $target === 'whatsapp' => whatsapp_link(),
        $target === 'bellen'   => phone_link(),
        $target === 'mail'     => mail_link(),
        preg_match('~^https?://\S+$~i', $target) === 1 => $target,
        default => null,
    };
}

// Omschrijving van een foto, voor Google en voor bezoekers die de foto niet kunnen zien.
function photo_alt(string $file): string
{
    static $photos = null;
    $photos ??= array_column(db_all('SELECT file, alt_nl, alt_en FROM photos'), null, 'file');
    return isset($photos[$file]) ? field($photos[$file], 'alt') : '';
}

// ---------- Instellingen en contact ----------

function setting(string $key, string $default = ''): string
{
    $GLOBALS['settings_cache'] ??= array_column(db_all('SELECT setting_key, value FROM settings'), 'value', 'setting_key');
    return (string) ($GLOBALS['settings_cache'][$key] ?? $default);
}

function save_setting(string $key, string $value): void
{
    // REPLACE werkt in MySQL en SQLite: bestaat de instelling al, dan wordt hij overschreven.
    db_run('REPLACE INTO settings (setting_key, value) VALUES (?, ?)', [$key, $value]);
    unset($GLOBALS['settings_cache']); // de volgende setting() haalt alles opnieuw op
}

// Instelling in de huidige taal, bijv. opening_hours_nl / opening_hours_en.
function setting_lang(string $key): string
{
    $value = setting($key . '_' . lang());
    return trim($value) === '' ? setting($key . '_nl') : $value;
}

// 033-7505833 -> 31337505833 (voor tel: en WhatsApp-links).
function intl_number(string $number): string
{
    $digits = preg_replace('/\D+/', '', $number) ?? '';
    if (str_starts_with($digits, '00')) {
        return substr($digits, 2);
    }
    if (str_starts_with($digits, '0')) {
        return '31' . substr($digits, 1);
    }
    return $digits;
}

function phone_link(): string
{
    return 'tel:+' . intl_number(setting('phone'));
}

function whatsapp_link(): string
{
    $text = lang() === 'en'
        ? 'Hello, I would like to make an appointment for my cargo bike.'
        : 'Hallo, ik wil graag een afspraak maken voor mijn bakfiets.';
    return 'https://wa.me/' . intl_number(setting('whatsapp')) . '?text=' . rawurlencode($text);
}

function mail_link(): string
{
    return 'mailto:' . setting('email');
}

// De tijdelijke melding voor bovenaan de website, of '' als er vandaag geen melding is.
function notice(): string
{
    $today = date('Y-m-d');
    $from = setting('notice_from');
    $until = setting('notice_until');

    if (setting('notice_active') !== '1' || ($from !== '' && $today < $from) || ($until !== '' && $today > $until)) {
        return '';
    }
    return setting_lang('notice');
}

// ---------- Openingstijden ----------

const DAYS = [
    'nl' => [1 => 'Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag', 'Zondag'],
    'en' => [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
];

// Openingstijden in de huidige taal: ['Maandag' => 'gesloten', 'Dinsdag' => '09.00 – 17.00', …]
function opening_hours(): array
{
    $hours = [];
    foreach (db_all('SELECT * FROM opening_hours ORDER BY day') as $row) {
        $hours[DAYS[lang()][$row['day']]] = opening_text($row, lang());
    }
    return $hours;
}

// Openingstijden als HTML-regels voor de website: "Maandag: gesloten<br>Dinsdag: 09.00 – 17.00…"
function opening_hours_html(): string
{
    $hours = opening_hours();
    return implode('<br>', array_map(fn ($day, $time) => e("$day: $time"), array_keys($hours), $hours));
}

function opening_text(array $row, string $lang): string
{
    if ($row['status'] === 'closed') {
        return $lang === 'en' ? 'closed' : 'gesloten';
    }
    $times = $row['time_from'] . ' – ' . $row['time_to'];
    if ($lang === 'nl') {
        $times = str_replace(':', '.', $times);
    }
    if ($row['status'] === 'appointment') {
        $times = ($lang === 'en' ? 'by appointment, ' : 'op afspraak, ') . $times;
    }
    return $times;
}

// ---------- Prijzen ----------

// Alle prijzen per groep: [['name_nl' => …, 'name_en' => …, 'rows' => [rij uit prices, …]], …]
// De website krijgt alleen wat zichtbaar is, het CMS vraagt alles op.
function price_groups(bool $all = false): array
{
    $groups = [];
    foreach (db_all('SELECT * FROM price_groups ORDER BY sort_order, id') as $group) {
        $rows = db_all('SELECT * FROM prices WHERE group_id = ? ORDER BY sort_order, id', [$group['id']]);
        if (!$all) {
            $rows = array_values(array_filter($rows, fn ($row) => (bool) $row['active']));
        }
        if ($all || $rows !== []) {
            $groups[] = $group + ['rows' => $rows];
        }
    }
    return $groups;
}

// De prijs voor "Servicebeurt vanaf …" op de homepagina, of '' als daar geen prijs moet staan.
function home_price(): string
{
    return (string) (db_one('SELECT price FROM prices WHERE id = ? AND active = 1', [(int) setting('home_price')])['price'] ?? '');
}

// ---------- Pagina's ----------

function get_page(string $key): ?array
{
    return db_one('SELECT * FROM pages WHERE page_key = ?', [$key]);
}

function upload_url(?string $file): ?string
{
    return $file ? url('uploads/' . rawurlencode($file)) : null;
}

// Titel voor het tabblad en Google. Niet ingevuld in het CMS? Dan de paginatitel met de bedrijfsnaam.
function seo_title(array $page): string
{
    $title = trim((string) ($page['seo_title_' . lang()] ?? ''));
    return $title !== '' ? $title : field($page, 'title') . ' | Bakfietsgarage Amersfoort';
}

// De blokken van een pagina zoals de editor in het CMS ze heeft opgeslagen.
function saved_blocks(array $page): array
{
    $blocks = json_decode((string) ($page['blocks'] ?? ''), true);
    if (is_array($blocks)) {
        return $blocks;
    }
    // Nog nooit opgeslagen met de editor: de tekst van de pagina is dan één tekstblok.
    $text = ['text_nl' => (string) $page['body_nl'], 'text_en' => (string) $page['body_en']];
    return trim(implode('', $text)) === '' ? [] : [['type' => 'text'] + $text];
}

// Eén blok als tekst voor text_to_html(). Is het Engels leeg, dan wordt het Nederlands gebruikt.
function block_text(array $block, string $lang): string
{
    $field = $block['type'] === 'button' ? 'label' : 'text';
    $words = trim($block["{$field}_{$lang}"] ?? '');
    if ($words === '') {
        $words = trim($block["{$field}_nl"] ?? '');
    }
    $photos = implode(', ', $block['photos'] ?? []);

    return match (true) {
        $block['type'] === 'text'                       => $words,
        $block['type'] === 'button' && $words !== ''    => "[knop: {$block['target']} | $words]",
        $block['type'] === 'photo' && $photos !== ''    => "[foto: $photos]",
        $block['type'] === 'collage' && $photos !== ''  => "[fotos: $photos]",
        default => '',
    };
}

// Voor de website: de blokken van een pagina los van elkaar, in de huidige taal.
// Handig als een blok een eigen plek krijgt, zoals de fotocollage bovenaan 'Over ons'.
// Elk blok heeft 'type' (text, photo, collage of button), 'html' en 'photos' ([['url' => …, 'alt' => …], …]).
function page_blocks(array $page): array
{
    return array_map(fn (array $block): array => [
        'type'   => $block['type'],
        'html'   => text_to_html(block_text($block, lang())),
        'photos' => array_map(fn ($file) => ['url' => upload_url($file), 'alt' => photo_alt($file)], $block['photos'] ?? []),
    ], saved_blocks($page));
}
