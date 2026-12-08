# CMS Bakfietsgarage Amersfoort

Het beheergedeelte (CMS) van de website van Bakfietsgarage Amersfoort, in gewone PHP zonder framework.
Hiermee past de klant zelf teksten, prijzen, foto's en contactgegevens aan, in het Nederlands en Engels.

Team (Het Bureau): Mahmoud (techniek en CMS), Nielan (website), Bas.

## Starten op je eigen laptop

Nodig: PHP 8.2 of hoger (zit in XAMPP). Lokaal is geen databaseserver nodig: we gebruiken SQLite.

1. Kopieer `config.example.php` naar `config.php`.
2. Maak de database, de startinhoud en het testaccount:

   ```bash
   php setup.php --email=admin@bakfietsgarage.test --password=cd6dc3ee5aec9ec7 --name=JouwNaam
   ```

3. Start de server:

   ```bash
   php -S localhost:8000
   ```

4. Open <http://localhost:8000/admin/> en log in:

   - E-mail: `admin@bakfietsgarage.test`
   - Wachtwoord: `cd6dc3ee5aec9ec7`

   Dit account is alleen om te testen. Iedereen kan dit lezen, dus gebruik op de live website een ander wachtwoord.

**Liever MySQL (bijvoorbeeld met Docker)?** Zet in `config.php` `'driver' => 'mysql'` en vul de gegevens in.
Stap 2 maakt de database dan in MySQL aan. Met Docker open je het CMS op <http://localhost/Web/fiets/admin/>.

**Na een `git pull`:** open één keer het CMS. Tabellen en kolommen die nog ontbreken, komen er dan vanzelf bij.
Wat al in je database staat, blijft staan.

## Wat de klant in het CMS kan

Het CMS is gemaakt naar de wireframes "CMS · …" en werkt op de computer en op de telefoon.

| Scherm | Wat je er doet |
| --- | --- |
| Overzicht | Snel naar wat je vaak aanpast. Per pagina zie je wanneer die is gewijzigd en of het Engels compleet is |
| Pagina's | Titel, introductie, foto bovenaan, de tekst voor Google en blokken: tekst, foto, fotocollage en knop |
| Prijzen | Groepen en regels toevoegen, verslepen en verwijderen. Kiezen welke prijs op de homepage staat |
| Gegevens en openingstijden | Tijdelijke melding met begin- en einddatum, contactgegevens en openingstijden per dag |
| Foto's | Uploaden (ook met de camera van je telefoon) en op een pagina zetten. Grote foto's worden vanzelf verkleind |
| Mijn account | Naam en wachtwoord |

- **Voorbeeld** bij een pagina bewaart je wijzigingen zonder ze op de website te zetten. Met **Publiceren** gaan ze live.
- Van elke pagina blijven de laatste 20 versies bewaard: **Vorige versie terugzetten**.
- **Wachtwoord vergeten:** via de link op de inlogpagina krijgt de klant een e-mail met een resetlink.
  Lokaal wordt geen echte mail verstuurd: de mail staat in `database/mail.log` en de link wordt op het scherm getoond.

## Database

Alle tabellen staan in `includes/schema.php`. Een kolom erbij? Zet hem daar neer en verhoog `DB_VERSION`.

`database/bakfietsgarage.sql` is dezelfde database als bestand, om te importeren in phpMyAdmin.
Er staan geen accounts in: maak die daarna met `php setup.php`.

| Tabel | Inhoud |
| --- | --- |
| `pages` | Eén rij per pagina (`page_key`: home, diensten, prijzen, merken, service, over-ons, contact) met `title`, `intro`, `body`, `seo_title` en `meta` (elk met `_nl` en `_en`), `image`, `blocks` en `draft` |
| `page_versions` | Oude versies van pagina's |
| `photos` | Foto's in de map `uploads/`, met een omschrijving (`alt_nl`, `alt_en`) |
| `services` | Diensten: `title`, `text` (elk `_nl` en `_en`), `sort_order`, `active` |
| `price_groups` | Groepen op de prijzenpagina: `name_nl`, `name_en`, `sort_order` |
| `prices` | Prijzen: `group_id`, `title`, `text` (elk `_nl` en `_en`), `price` (leeg = op aanvraag), `sort_order`, `active` |
| `opening_hours` | Eén rij per dag (1 = maandag): `status` (open, appointment of closed), `time_from`, `time_to` |
| `settings` | Contactgegevens, tijdelijke melding (`notice_…`), contactbalk, `home_price`, `db_version` |
| `users` | Admin-accounts (wachtwoorden als hash) |
| `login_attempts` | Mislukte inlogpogingen (blokkade na 5 fouten) |
| `password_resets` | Links voor "wachtwoord vergeten" (hash van de code, 1 uur geldig, één keer te gebruiken) |

## Voor de website (Nielan)

Laad bovenaan elke pagina `includes/bootstrap.php`. Daarna kun je deze functies uit `includes/functions.php` gebruiken:

| Functie | Wat het doet |
| --- | --- |
| `set_lang('nl')` / `lang()` | Taal instellen en opvragen |
| `get_page('home')` | Rij uit `pages` |
| `field($rij, 'title')` | Veld in de huidige taal (Engels leeg = Nederlands) |
| `text_to_html($tekst)` | CMS-tekst naar veilige HTML, ook met de foto's en knoppen uit de editor |
| `seo_title($page)` | Titel voor `<title>` |
| `page_blocks($page)` | De blokken van een pagina los van elkaar, als je er één op een eigen plek wilt zetten |
| `price_groups()` | Alle prijzen per groep |
| `home_price()` | De prijs voor "Servicebeurt vanaf" op de homepage (leeg = niet tonen) |
| `opening_hours()` | Openingstijden: `['Maandag' => 'gesloten', 'Dinsdag' => '09.00 – 17.00', …]` |
| `notice()` | De tijdelijke melding van vandaag (leeg = geen melding) |
| `setting('phone')`, `setting_lang('contact_bar')` | Contactgegevens en de tekst in de contactbalk |
| `phone_link()`, `whatsapp_link()`, `mail_link()` | Links voor de contactknoppen |
| `upload_url($page['image'])` | URL van een foto uit het CMS |
| `db_all($sql, [$waarden])` | Bijv. `db_all('SELECT * FROM services WHERE active = 1 ORDER BY sort_order')` |
| `e($tekst)` | Tekst veilig in HTML zetten: gebruik dit voor alles uit de database |

De URL's per pagina en taal staan in `includes/routes.php` (`PAGES`). Het CMS gebruikt die voor de links naar de website.

### Nog te koppelen

Dit kan de klant al invullen in het CMS, maar staat nog niet op de website:

```php
// templates/layout.php: de titel voor Google
<title><?= e($page ? seo_title($page) : $title . ' | Bakfietsgarage Amersfoort') ?></title>

// templates/layout.php, bovenaan de <body>: de tijdelijke melding
<?php if (notice() !== ''): ?><p class="notice"><?= e(notice()) ?></p><?php endif; ?>

// templates/pages/home.php: de prijs die de klant heeft gekozen
$fromPrice = home_price();

// templates/pages/prijzen.php (dit bestand is er nog niet): de prijzen
<?php foreach (price_groups() as $group): ?>
    <h2><?= e(field($group, 'name')) ?></h2>
    <table>
        <?php foreach ($group['rows'] as $row): ?>
            <tr>
                <td><strong><?= e(field($row, 'title')) ?></strong><br><?= e(field($row, 'text')) ?></td>
                <td><?= e($row['price'] ?: (lang() === 'en' ? 'On request' : 'Op aanvraag')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endforeach; ?>

// templates/pages/diensten.php (dit bestand is er nog niet): de diensten
<?php foreach (db_all('SELECT * FROM services WHERE active = 1 ORDER BY sort_order') as $service): ?>
    <h2><?= e(field($service, 'title')) ?></h2>
    <p><?= e(field($service, 'text')) ?></p>
<?php endforeach; ?>
```

## Afspraken in de code

- Alles uit de database of een formulier gaat door `e()` voordat het in HTML komt.
- Queries altijd met `?` en een array met waarden, nooit met variabelen in de SQL.
- Elk admin-formulier heeft `<?= csrf_field() ?>` en de verwerking begint met `csrf_check()`.

## Live zetten

1. Hosting met PHP 8.2+ en MySQL.
2. Bestanden uploaden (zonder `config.php` en `database/*.sqlite`).
3. Op de server `config.php` maken met `'driver' => 'mysql'`, de databasegegevens, `'debug' => false`,
   `'site_url' => 'https://bakfietsgarage.nl'` en `'mail' => ['method' => 'mail', ...]`.
   Test daarna of de mail van "wachtwoord vergeten" echt aankomt.
4. Via SSH `php setup.php --email=... --password=... --name=...` draaien voor het account van de klant.
   Kies een nieuw wachtwoord, niet dat van het testaccount.
5. Domein bakfietsgarage.nl (Hostnet) naar de nieuwe hosting laten wijzen en HTTPS aanzetten.
