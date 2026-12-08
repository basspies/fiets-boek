<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$user = require_login();

// De lijst met diensten op de pagina Diensten.

$errors = [];
$services = db_all('SELECT * FROM services ORDER BY sort_order, id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Een bestaande dienst heeft een nummer als sleutel, een nieuwe krijgt van het script iets als "n1".
    $services = [];
    foreach (post_rows('services') as $k => $service) {
        $services[] = [
            'id'       => $k,
            'title_nl' => clean($service['title_nl'] ?? '', 200),
            'title_en' => clean($service['title_en'] ?? '', 200),
            'text_nl'  => clean($service['text_nl'] ?? '', 2000),
            'text_en'  => clean($service['text_en'] ?? '', 2000),
            'active'   => isset($service['active']) ? 1 : 0,
        ];
    }
    if (in_array('', array_column($services, 'title_nl'), true)) {
        $errors[] = 'Geef elke dienst een Nederlandse naam.';
    }

    if ($errors === []) {
        db()->beginTransaction();
        foreach ($services as $i => $service) {
            save_row('services', $service['id'], array_diff_key($service, ['id' => 0]) + ['sort_order' => ($i + 1) * 10]);
        }
        foreach (post_ids('deleted') as $id) {
            db_run('DELETE FROM services WHERE id = ?', [$id]);
        }
        db_run("UPDATE pages SET updated_at = ?, updated_by = ? WHERE page_key = 'diensten'", [date('Y-m-d H:i:s'), $user['id']]);
        db()->commit();

        flash('De diensten zijn opgeslagen en staan op de website.');
        redirect(admin_url('services.php?lang=' . active_lang()));
    }
}

function service_fields(array $service): void
{
    $k = (string) $service['id'];
    ?>
    <div class="block" data-item="service"<?= is_int($service['id']) ? ' data-id="' . $k . '" data-deleted="deleted[]"' : '' ?>>
        <div class="block-head">
            <strong>Dienst</strong>
            <?= item_tools('Dienst') ?>
        </div>
        <?php foreach (LANGS as $l): ?>
            <label class="field only-<?= $l ?>">
                <span class="lbl">Naam</span>
                <input class="in" name="services[<?= e($k) ?>][title_<?= $l ?>]" value="<?= e($service["title_$l"]) ?>" maxlength="200"<?= $l === 'nl' ? ' required' : '' ?>>
            </label>
            <label class="field only-<?= $l ?>">
                <span class="lbl">Omschrijving</span>
                <textarea class="in" name="services[<?= e($k) ?>][text_<?= $l ?>]" rows="3" maxlength="2000"><?= e($service["text_$l"]) ?></textarea>
            </label>
        <?php endforeach; ?>
        <label class="check">
            <input type="checkbox" name="services[<?= e($k) ?>][active]" value="1"<?= $service['active'] ? ' checked' : '' ?>> Tonen op de website
        </label>
    </div>
    <?php
}

$adminTitle = 'Diensten';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <div>
        <a class="crumb" href="<?= e(admin_url('page.php?key=diensten')) ?>">Pagina Diensten</a>
        <h1>Lijst met diensten</h1>
    </div>
    <span class="note" data-changed hidden>Wijzigingen nog niet opgeslagen</span>
    <div class="buttons">
        <a class="btn" href="<?= e(page_url('diensten', 'nl')) ?>" target="_blank" rel="noopener" data-saved-only>Voorbeeld</a>
        <button form="services" class="btn solid">Opslaan</button>
    </div>
</header>
<?php lang_tabs(); ?>

<form method="post" action="<?= e(admin_url('services.php')) ?>" id="services" class="page-body narrow" autocomplete="off" data-warn<?= $errors === [] ? '' : ' data-dirty' ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="lang" value="<?= e(active_lang()) ?>">
    <?php foreach (post_ids('deleted') as $id): ?><input type="hidden" name="deleted[]" value="<?= $id ?>"><?php endforeach; ?>

    <?php show_messages($errors); ?>

    <div class="blocks" data-list="service">
        <?php foreach ($services as $service): ?>
            <?php service_fields($service); ?>
        <?php endforeach; ?>
    </div>
    <div><button type="button" class="btn" data-add="service" data-to="service">+ Dienst toevoegen</button></div>
</form>

<template id="service"><?php service_fields(['id' => '__KEY__', 'title_nl' => '', 'title_en' => '', 'text_nl' => '', 'text_en' => '', 'active' => 1]); ?></template>
<?php require __DIR__ . '/_footer.php'; ?>
