<?php
declare(strict_types=1);

// Functies voor de inhoud van een pagina: titel, introductie, blokken en de teksten voor Google.
// Gebruikt door de pagina-editor (page.php) en het voorbeeld (preview.php).

// Tekstvelden van een pagina (in het Nederlands en Engels) met hun maximale lengte.
const PAGE_FIELDS = ['title' => 200, 'intro' => 1000, 'seo_title' => 200, 'meta' => 300];

const BLOCK_TYPES = ['text' => 'Tekstblok', 'photo' => 'Foto', 'collage' => 'Fotocollage', 'button' => 'Knop'];

// Waar een knop of link in de tekst naartoe kan (zie ook link_url() in includes/functions.php).
const CONTACT_LINKS = ['whatsapp' => 'WhatsApp', 'bellen' => 'Bellen', 'mail' => 'E-mail'];

// De inhoud van een pagina zoals die nu op de website staat.
function page_content(array $page): array
{
    $content = ['image' => (string) $page['image'], 'blocks' => saved_blocks($page)];
    foreach (PAGE_FIELDS as $field => $max) {
        foreach (LANGS as $lang) {
            $content["{$field}_{$lang}"] = (string) $page["{$field}_{$lang}"];
        }
    }
    return $content;
}

// De wijzigingen die wel bewaard maar nog niet gepubliceerd zijn. Geeft null als die er niet zijn.
function page_draft(array $page): ?array
{
    $draft = json_decode((string) $page['draft'], true);
    return is_array($draft) ? array_merge(page_content($page), $draft) : null;
}

// De inhoud die in de editor is ingevuld.
function content_from_post(): array
{
    $content = ['image' => post('image', 100), 'blocks' => []];

    foreach (PAGE_FIELDS as $field => $max) {
        foreach (LANGS as $lang) {
            $content["{$field}_{$lang}"] = post("{$field}_{$lang}", $max);
        }
    }

    foreach (post_rows('blocks') as $block) {
        $type = clean($block['type'] ?? '', 20);

        if ($type === 'text') {
            $content['blocks'][] = [
                'type'    => $type,
                'text_nl' => clean($block['text_nl'] ?? '', 10000),
                'text_en' => clean($block['text_en'] ?? '', 10000),
            ];
        } elseif ($type === 'photo' || $type === 'collage') {
            $photos = is_array($block['photos'] ?? null) ? array_filter($block['photos'], 'is_string') : [];
            $content['blocks'][] = ['type' => $type, 'photos' => $photos];
        } elseif ($type === 'button') {
            $target = clean($block['target'] ?? '', 50);
            $content['blocks'][] = [
                'type'     => $type,
                'label_nl' => clean($block['label_nl'] ?? '', 100),
                'label_en' => clean($block['label_en'] ?? '', 100),
                'target'   => $target === 'url' ? clean($block['url'] ?? '', 500) : $target,
            ];
        }
    }
    return existing_photos_only($content);
}

// Haalt foto's weg die niet (meer) in de fotolijst staan.
function existing_photos_only(array $content): array
{
    $photos = array_column(all_photos(), 'file');

    if (!in_array($content['image'], $photos, true)) {
        $content['image'] = '';
    }
    foreach ($content['blocks'] as $i => $block) {
        if (isset($block['photos'])) {
            $content['blocks'][$i]['photos'] = array_values(array_intersect($block['photos'], $photos));
        }
    }
    return $content;
}

// Dezelfde inhoud, maar dan als kolommen van de tabel pages.
function content_columns(array $content): array
{
    $columns = $content;
    $columns['image'] = $content['image'] ?: null;
    $columns['blocks'] = json_encode($content['blocks'], JSON_UNESCAPED_UNICODE);

    // De website toont body_nl en body_en. Is er nog niets vertaald, dan blijft body_en leeg:
    // de Engelse website laat dan de Nederlandse tekst zien.
    $translated = false;
    foreach ($content['blocks'] as $block) {
        $translated = $translated || ($block['text_en'] ?? '') . ($block['label_en'] ?? '') !== '';
    }
    foreach (LANGS as $lang) {
        $texts = array_map(fn ($block) => block_text($block, $lang), $content['blocks']);
        $columns["body_$lang"] = $lang === 'nl' || $translated ? implode("\n\n", array_filter($texts)) : '';
    }
    return $columns;
}

// Zet de inhoud live op de website. De oude versie wordt bewaard, zodat je die kunt terugzetten.
function publish_page(array $page, array $content, array $user): void
{
    $old = page_content($page);

    db()->beginTransaction();
    if ($old != $content) {
        db_run(
            'INSERT INTO page_versions (page_key, content, user_id, created_at) VALUES (?, ?, ?, ?)',
            [$page['page_key'], json_encode($old, JSON_UNESCAPED_UNICODE), $page['updated_by'], $page['updated_at']]
        );
        // Per pagina bewaren we de laatste 20 versies.
        $tooOld = db_one('SELECT id FROM page_versions WHERE page_key = ? ORDER BY id DESC LIMIT 1 OFFSET 20', [$page['page_key']]);
        if ($tooOld) {
            db_run('DELETE FROM page_versions WHERE page_key = ? AND id <= ?', [$page['page_key'], $tooOld['id']]);
        }
    }

    $columns = content_columns($content) + ['draft' => null, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => $user['id']];
    $set = implode(', ', array_map(fn ($column) => "$column = ?", array_keys($columns)));
    db_run("UPDATE pages SET $set WHERE page_key = ?", [...array_values($columns), $page['page_key']]);
    db()->commit();
}

function save_draft(string $key, ?array $content): void
{
    $json = $content === null ? null : json_encode($content, JSON_UNESCAPED_UNICODE);
    db_run('UPDATE pages SET draft = ? WHERE page_key = ?', [$json, $key]);
}

// Zet een foto uit de fotolijst op de pagina: in de collage als die er is, anders als nieuw fotoblok.
function add_photo_to_content(array $content, string $file): array
{
    foreach ($content['blocks'] as $i => $block) {
        if ($block['type'] === 'collage') {
            $content['blocks'][$i]['photos'][] = $file;
            return $content;
        }
    }
    $content['blocks'][] = ['type' => 'photo', 'photos' => [$file]];
    return $content;
}

// ---------- Overzicht van de pagina's ----------

// Prijzen en contactgegevens hebben een eigen scherm. De andere pagina's openen in de editor.
function page_edit_url(string $key): string
{
    return admin_url(match ($key) {
        'prijzen' => 'prices.php',
        'contact' => 'settings.php',
        default   => 'page.php?key=' . urlencode($key),
    });
}

// Staat bij elke Nederlandse tekst ook een Engelse?
function is_translated(array $row, array $fields): bool
{
    foreach ($fields as $field) {
        if (trim($row["{$field}_nl"] ?? '') !== '' && trim($row["{$field}_en"] ?? '') === '') {
            return false;
        }
    }
    return true;
}

// Is de hele pagina vertaald, met alle blokken, diensten en prijzen die erop staan?
function page_is_translated(array $page): bool
{
    $rows = [$page, ...saved_blocks($page)];
    if ($page['page_key'] === 'diensten') {
        $rows = [...$rows, ...db_all('SELECT * FROM services WHERE active = 1')];
    }
    if ($page['page_key'] === 'prijzen') {
        foreach (price_groups() as $group) {
            $rows = [...$rows, $group, ...$group['rows']];
        }
    }

    foreach ($rows as $row) {
        if (!is_translated($row, ['title', 'intro', 'meta', 'text', 'label', 'name'])) {
            return false;
        }
    }
    return true;
}

// ---------- De blokken in de editor ----------

// Eén blok in de editor. $k is het nummer van het blok in het formulier.
function block_editor(string $k, array $block): void
{
    $name = "blocks[$k]";
    $type = $block['type'];
    ?>
    <div class="block" data-item="block">
        <input type="hidden" name="<?= e($name) ?>[type]" value="<?= e($type) ?>">
        <div class="block-head">
            <strong><?= e(BLOCK_TYPES[$type]) ?></strong>
            <?php if ($type === 'collage'): ?><span class="note">Sleep foto's om de volgorde te wijzigen</span><?php endif; ?>
            <?= item_tools('Blok') ?>
        </div>

        <?php if ($type === 'text'): ?>
            <div class="text-tools">
                <button type="button" class="tool" data-text="bold" aria-label="Vet"><b>B</b></button>
                <button type="button" class="tool" data-text="italic" aria-label="Schuin"><i>I</i></button>
                <button type="button" class="tool" data-text="link">Link</button>
                <button type="button" class="tool" data-text="list">Lijst</button>
                <button type="button" class="tool" data-text="heading">Kop</button>
            </div>
            <?php foreach (LANGS as $lang): ?>
                <textarea class="in grow only-<?= $lang ?>" name="<?= e($name) ?>[text_<?= $lang ?>]" rows="8" maxlength="10000" aria-label="Tekst"><?= e($block["text_$lang"] ?? '') ?></textarea>
            <?php endforeach; ?>

        <?php elseif ($type === 'button'): ?>
            <div class="fields">
                <?php foreach (LANGS as $lang): ?>
                    <label class="field only-<?= $lang ?>">
                        <span class="lbl">Tekst op de knop</span>
                        <input class="in" name="<?= e($name) ?>[label_<?= $lang ?>]" value="<?= e($block["label_$lang"] ?? '') ?>" maxlength="100">
                    </label>
                <?php endforeach; ?>
                <?php link_fields('Waar gaat de knop naartoe?', $block['target'] ?? 'contact', "{$name}[target]", "{$name}[url]"); ?>
            </div>

        <?php else: ?>
            <?php photo_fields("{$name}[photos][]", $block['photos'] ?? [], $type === 'photo'); ?>
        <?php endif; ?>
    </div>
    <?php
}

// Foto's kiezen, verslepen en weghalen. Bij $single mag er maar één foto in.
function photo_fields(string $name, array $files, bool $single): void
{
    ?>
    <div class="photos<?= $single ? ' photos-single' : '' ?>" data-list="photo" data-name="<?= e($name) ?>">
        <?php foreach ($files as $file): ?>
            <?php photo_thumb($name, $file, (string) upload_url($file)); ?>
        <?php endforeach; ?>
        <button type="button" class="photo-add" data-pick-photo><?= $single ? 'Foto kiezen' : '+ Foto toevoegen' ?></button>
    </div>
    <?php
}

function photo_thumb(string $name, string $file, string $url): void
{
    ?>
    <div class="photo" data-item="photo">
        <input type="hidden" name="<?= e($name) ?>" value="<?= e($file) ?>">
        <button type="button" class="photo-grip" data-grip aria-label="Foto verplaatsen"><img src="<?= e($url) ?>" alt="" draggable="false"></button>
        <button type="button" class="photo-remove" data-remove aria-label="Foto weghalen"><?= ICONS['trash'] ?></button>
    </div>
    <?php
}

// Keuzelijst voor een knop of link: een eigen pagina, contact of een ander webadres.
function link_fields(string $label, string $target, string $name = '', string $urlName = ''): void
{
    $isUrl = !isset(PAGE_NAMES[$target]) && !isset(CONTACT_LINKS[$target]);
    ?>
    <div class="fields" data-link>
        <label class="field">
            <span class="lbl"><?= e($label) ?></span>
            <select class="in" name="<?= e($name) ?>">
                <?php foreach (['Pagina van de website' => PAGE_NAMES, 'Contact' => CONTACT_LINKS, 'Anders' => ['url' => 'Een ander webadres']] as $group => $options): ?>
                    <optgroup label="<?= e($group) ?>">
                        <?php foreach ($options as $value => $text): ?>
                            <option value="<?= e($value) ?>"<?= $value === ($isUrl ? 'url' : $target) ? ' selected' : '' ?>><?= e($text) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field"<?= $isUrl ? '' : ' hidden' ?>>
            <span class="lbl">Webadres</span>
            <input class="in" type="url" name="<?= e($urlName) ?>" value="<?= $isUrl ? e($target) : '' ?>" placeholder="https://" pattern="https?://.+"<?= $isUrl ? ' required' : '' ?>>
        </label>
    </div>
    <?php
}
