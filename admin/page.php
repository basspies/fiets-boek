<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require __DIR__ . '/_content.php';
$user = require_login();

$key = clean($_GET['key'] ?? '', 50);
$page = isset(PAGE_NAMES[$key]) ? get_page($key) : null;
if ($page === null) {
    http_response_code(404);
    exit('Pagina niet gevonden.');
}

$formUrl = admin_url('page.php?key=' . urlencode($key));
$backUrl = $formUrl . '&lang=' . active_lang();
$errors = [];

$content = page_draft($page) ?? page_content($page);
$changed = $page['draft'] !== null; // zijn er wijzigingen die nog niet op de website staan?

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'discard') {
        save_draft($key, null);
        flash('De wijzigingen zijn weggegooid. Je ziet weer wat er op de website staat.');
        redirect($backUrl);
    }

    if (isset($_POST['restore'])) {
        $version = db_one('SELECT content FROM page_versions WHERE id = ? AND page_key = ?', [(int) $_POST['restore'], $key]);
        if ($version) {
            save_draft($key, existing_photos_only(json_decode($version['content'], true)));
            flash('De oude versie staat klaar. Kijk of alles klopt en klik dan op Publiceren.');
        }
        redirect($backUrl);
    }

    $content = content_from_post();
    $changed = true;

    if ($action === 'preview') {
        save_draft($key, $content);
        redirect(admin_url('preview.php?key=' . urlencode($key) . '&lang=' . active_lang()));
    }

    if ($content['title_nl'] === '') {
        $errors[] = 'Vul de Nederlandse paginatitel in.';
    } else {
        publish_page($page, $content, $user);
        flash('Gepubliceerd. De pagina "' . PAGE_NAMES[$key] . '" is bijgewerkt op de website.');
        redirect($backUrl);
    }
} elseif (isset($_GET['photo'])) {
    // Hier kom je via "Op een pagina zetten" bij een foto.
    $photo = db_one('SELECT file FROM photos WHERE id = ?', [(int) $_GET['photo']]);
    if ($photo) {
        $content = add_photo_to_content($content, $photo['file']);
        $changed = true;
        flash('De foto is toegevoegd. Zet hem op de goede plek en klik op Publiceren.');
    }
}

$editor = db_one('SELECT name, email FROM users WHERE id = ?', [$page['updated_by']]);
$versions = db_all(
    'SELECT v.id, v.created_at, v.user_id, u.name, u.email FROM page_versions v
     LEFT JOIN users u ON u.id = v.user_id WHERE v.page_key = ? ORDER BY v.id DESC',
    [$key]
);

$adminTitle = PAGE_NAMES[$key];
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <div>
        <a class="crumb" href="<?= e(admin_url('pages.php')) ?>">Pagina's</a>
        <h1><?= e(PAGE_NAMES[$key]) ?></h1>
    </div>
    <span class="note" data-changed<?= $changed ? '' : ' hidden' ?>>Wijzigingen nog niet gepubliceerd</span>
    <div class="buttons">
        <button form="editor" name="action" value="preview" class="btn" formnovalidate>Voorbeeld</button>
        <button form="editor" name="action" value="publish" class="btn solid">Publiceren</button>
    </div>
</header>
<?php lang_tabs(); ?>

<form method="post" action="<?= e($formUrl) ?>" id="editor" class="page-body editor" autocomplete="off" data-warn<?= $errors !== [] || isset($_GET['photo']) ? ' data-dirty' : '' ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="lang" value="<?= e(active_lang()) ?>">

    <div class="editor-main">
        <?php show_messages($errors); ?>
        <p class="note only-en">Laat je een Engels veld leeg, dan staat op de Engelse website de Nederlandse tekst.</p>

        <?php foreach (LANGS as $l): ?>
            <label class="field only-<?= $l ?>">
                <span class="lbl">Paginatitel</span>
                <input class="in" name="title_<?= $l ?>" value="<?= e($content["title_$l"]) ?>" maxlength="200"<?= $l === 'nl' ? ' required' : '' ?>>
            </label>
            <label class="field only-<?= $l ?>">
                <span class="lbl">Introductie</span>
                <textarea class="in" name="intro_<?= $l ?>" rows="3" maxlength="1000"><?= e($content["intro_$l"]) ?></textarea>
            </label>
        <?php endforeach; ?>

        <?php if ($key === 'diensten'): ?>
            <div class="block soft">
                <strong>Diensten op deze pagina</strong>
                <p><?= e(implode(', ', array_column(db_all('SELECT title_nl FROM services WHERE active = 1 ORDER BY sort_order, id'), 'title_nl'))) ?></p>
                <a href="<?= e(admin_url('services.php')) ?>">Diensten aanpassen</a>
            </div>
        <?php elseif ($key === 'prijzen'): ?>
            <div class="block soft"><strong>Prijzen op deze pagina</strong><a href="<?= e(admin_url('prices.php')) ?>">Prijzen aanpassen</a></div>
        <?php elseif ($key === 'contact'): ?>
            <div class="block soft"><strong>Contactgegevens op deze pagina</strong><a href="<?= e(admin_url('settings.php')) ?>">Gegevens en openingstijden aanpassen</a></div>
        <?php endif; ?>

        <div class="blocks" data-list="block">
            <?php foreach ($content['blocks'] as $i => $block): ?>
                <?php block_editor((string) $i, $block); ?>
            <?php endforeach; ?>
        </div>

        <details class="add-menu">
            <summary class="btn">+ Blok toevoegen</summary>
            <div>
                <?php foreach (['text' => 'Tekst', 'photo' => 'Foto', 'collage' => 'Fotocollage', 'button' => 'Knop'] as $type => $label): ?>
                    <button type="button" class="btn" data-add="block-<?= $type ?>" data-to="block"><?= $label ?></button>
                <?php endforeach; ?>
            </div>
        </details>
    </div>

    <aside class="editor-side">
        <div class="block soft">
            <strong>Status</strong>
            <p>
                Online sinds <?= e(nl_date($page['updated_at'], true)) ?>
                <?php if ($page['updated_by']): ?><br>Laatst gewijzigd door <?= e(user_name($editor)) ?><?php endif; ?>
            </p>
            <?php if ($page['draft'] !== null): ?>
                <button class="link" name="action" value="discard" formnovalidate data-confirm="Weet je het zeker? Alle wijzigingen die nog niet gepubliceerd zijn, gaan weg.">Wijzigingen weggooien</button>
            <?php endif; ?>
            <?php if ($versions !== []): ?>
                <details>
                    <summary>Vorige versie terugzetten</summary>
                    <ul class="versions">
                        <?php foreach ($versions as $version): ?>
                            <li>
                                <button class="link" name="restore" value="<?= (int) $version['id'] ?>" formnovalidate data-confirm="De versie van <?= e(nl_date($version['created_at'], true)) ?> klaarzetten? Hij komt pas op de website als je op Publiceren klikt."><?= e(nl_date($version['created_at'], true)) ?></button>
                                <?php if ($version['user_id']): ?><span class="note"><?= e(user_name($version)) ?></span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        </div>

        <div class="block">
            <strong>Foto bovenaan</strong>
            <?php photo_fields('image', array_filter([$content['image']]), true); ?>
        </div>

        <div class="block">
            <strong>Vindbaar in Google</strong>
            <?php foreach (LANGS as $l): ?>
                <label class="field only-<?= $l ?>">
                    <span class="lbl">Titel</span>
                    <input class="in" name="seo_title_<?= $l ?>" value="<?= e($content["seo_title_$l"]) ?>" maxlength="200" placeholder="<?= e(($content["title_$l"] ?: $content['title_nl']) . ' | Bakfietsgarage Amersfoort') ?>">
                </label>
                <label class="field only-<?= $l ?>">
                    <span class="lbl">Omschrijving</span>
                    <textarea class="in grow" name="meta_<?= $l ?>" rows="5" maxlength="155"><?= e($content["meta_$l"]) ?></textarea>
                    <span class="note" data-counter></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="block">
            <strong>Opmaak staat vast</strong>
            <p class="note">Kleuren, menu en indeling blijven zoals ontworpen. Zo kan er niets per ongeluk scheef gaan.</p>
        </div>
    </aside>
</form>

<?php foreach (BLOCK_TYPES as $type => $label): ?>
    <template id="block-<?= $type ?>"><?php block_editor('__KEY__', ['type' => $type]); ?></template>
<?php endforeach; ?>
<template id="photo"><?php photo_thumb('__NAME__', '__FILE__', '__URL__'); ?></template>

<dialog id="photo-dialog" aria-label="Foto kiezen">
    <form method="dialog" class="dialog-head">
        <h2>Foto kiezen</h2>
        <button class="btn">Sluiten</button>
    </form>
    <div class="photos" data-library>
        <?php upload_button('+ Foto uploaden'); ?>
        <?php foreach (all_photos() as $photo): ?>
            <button type="button" class="photo" data-choose="<?= e($photo['file']) ?>"><img src="<?= e(upload_url($photo['file'])) ?>" alt="<?= e($photo['alt_nl'] ?: 'Foto van ' . nl_date($photo['created_at'])) ?>" loading="lazy"></button>
        <?php endforeach; ?>
    </div>
    <p class="note" role="status" data-upload-status></p>
</dialog>

<dialog id="link-dialog" aria-label="Link toevoegen">
    <form method="dialog">
        <h2>Link toevoegen</h2>
        <?php link_fields('Waar gaat de link naartoe?', 'contact'); ?>
        <div class="buttons">
            <button type="button" class="btn" data-close>Annuleren</button>
            <button class="btn solid" value="ok">Link toevoegen</button>
        </div>
    </form>
</dialog>
<?php require __DIR__ . '/_footer.php'; ?>
