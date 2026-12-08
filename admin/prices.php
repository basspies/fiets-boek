<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$user = require_login();

// "59" wordt "€ 59" en "59,5" wordt "€ 59,50". Andere tekst, zoals "vanaf € 59", blijft staan.
function format_price(string $price): string
{
    if (!preg_match('/^€?\s*(\d+)(?:[.,](\d{1,2}|-))?$/u', $price, $match)) {
        return $price;
    }
    $cents = str_pad(rtrim($match[2] ?? '', '-'), 2, '0');
    return '€ ' . $match[1] . ($cents === '00' ? '' : ',' . $cents);
}

// De groepen en regels uit het formulier, in dezelfde vorm als price_groups().
// Een bestaande groep of regel heeft een nummer als sleutel, een nieuwe krijgt van het script iets als "n1".
function prices_from_post(): array
{
    $groups = [];
    foreach (post_rows('groups') as $k => $group) {
        $groups[$k] = [
            'id'      => $k,
            'name_nl' => clean($group['name_nl'] ?? '', 100),
            'name_en' => clean($group['name_en'] ?? '', 100),
            'rows'    => [],
        ];
    }
    foreach (post_rows('rows') as $k => $row) {
        $group = $row['group'] ?? '';
        if (is_string($group) && isset($groups[$group])) {
            $groups[$group]['rows'][] = [
                'id'       => $k,
                'title_nl' => clean($row['title_nl'] ?? '', 200),
                'title_en' => clean($row['title_en'] ?? '', 200),
                'text_nl'  => clean($row['text_nl'] ?? '', 500),
                'text_en'  => clean($row['text_en'] ?? '', 500),
                'price'    => format_price(clean($row['price'] ?? '', 50)),
                'active'   => isset($row['hidden']) && !isset($row['show']) ? 0 : 1,
            ];
        }
    }
    return $groups;
}

function save_prices(array $groups, array $user): void
{
    db()->beginTransaction();

    $rowIds = [];
    $groupSort = $rowSort = 0;
    foreach ($groups as $group) {
        $groupId = save_row('price_groups', $group['id'], [
            'name_nl'    => $group['name_nl'],
            'name_en'    => $group['name_en'],
            'sort_order' => $groupSort += 10,
        ]);
        foreach ($group['rows'] as $row) {
            $columns = array_diff_key($row, ['id' => 0]) + ['group_id' => $groupId, 'sort_order' => $rowSort += 10];
            $rowIds[$row['id']] = save_row('prices', $row['id'], $columns);
        }
    }

    foreach (post_ids('deleted_rows') as $id) {
        db_run('DELETE FROM prices WHERE id = ?', [$id]);
    }
    foreach (post_ids('deleted_groups') as $id) {
        db_run('DELETE FROM prices WHERE group_id = ?', [$id]);
        db_run('DELETE FROM price_groups WHERE id = ?', [$id]);
    }

    save_setting('home_price', (string) ($rowIds[post('home_price', 30)] ?? ''));

    // De tekst boven de prijzen is de introductie van de pagina Prijzen.
    db_run(
        "UPDATE pages SET intro_nl = ?, intro_en = ?, updated_at = ?, updated_by = ? WHERE page_key = 'prijzen'",
        [post('intro_nl', 1000), post('intro_en', 1000), date('Y-m-d H:i:s'), $user['id']]
    );

    db()->commit();
}

$errors = [];
$page = get_page('prijzen');
$intro = ['nl' => $page['intro_nl'], 'en' => $page['intro_en']];
$homePrice = setting('home_price');
$groups = price_groups(true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $groups = prices_from_post();
    $intro = ['nl' => post('intro_nl', 1000), 'en' => post('intro_en', 1000)];
    $homePrice = post('home_price', 30);

    foreach ($groups as $group) {
        if ($group['name_nl'] === '') {
            $errors['group'] = 'Geef elke groep een Nederlandse naam.';
        }
        if (in_array('', array_column($group['rows'], 'title_nl'), true)) {
            $errors['row'] = 'Vul bij elke regel de Nederlandse naam van de dienst in.';
        }
    }
    if ($errors === []) {
        save_prices($groups, $user);
        flash('De prijzen zijn opgeslagen en staan op de website.');
        redirect(admin_url('prices.php?lang=' . active_lang()));
    }
}

function price_group(array $group): void
{
    $k = (string) $group['id'];
    ?>
    <section class="group" data-item="group" data-key="<?= e($k) ?>"<?= is_int($group['id']) ? ' data-id="' . $k . '" data-deleted="deleted_groups[]"' : '' ?>>
        <div class="group-head">
            <?php foreach (LANGS as $l): ?>
                <input class="in group-name only-<?= $l ?>" name="groups[<?= e($k) ?>][name_<?= $l ?>]" value="<?= e($group["name_$l"]) ?>" maxlength="100" aria-label="Naam van de groep" placeholder="Naam van de groep"<?= $l === 'nl' ? ' required' : '' ?>>
            <?php endforeach; ?>
            <?= item_tools('Groep') ?>
        </div>
        <div class="row head" aria-hidden="true"><span></span><span>Dienst</span><span>Toelichting</span><span>Prijs (€)</span><span></span></div>
        <div class="rows" data-list="row">
            <?php foreach ($group['rows'] as $row): ?>
                <?php price_row($row, $k); ?>
            <?php endforeach; ?>
        </div>
        <button type="button" class="add" data-add="price-row" data-to="row">+ Regel toevoegen</button>
    </section>
    <?php
}

function price_row(array $row, string $group): void
{
    $k = (string) $row['id'];
    ?>
    <div class="row" data-item="row" data-key="<?= e($k) ?>"<?= is_int($row['id']) ? ' data-id="' . $k . '" data-deleted="deleted_rows[]"' : '' ?>>
        <input type="hidden" name="rows[<?= e($k) ?>][group]" value="<?= e($group) ?>" data-group>
        <button type="button" class="grip" data-grip aria-label="Regel verplaatsen: slepen of met de pijltjestoetsen"><?= ICONS['grip'] ?></button>
        <?php foreach (LANGS as $l): ?>
            <input class="in row-title only-<?= $l ?>" name="rows[<?= e($k) ?>][title_<?= $l ?>]" value="<?= e($row["title_$l"]) ?>" maxlength="200" aria-label="Dienst" placeholder="Dienst"<?= $l === 'nl' ? ' required' : '' ?>>
            <textarea class="in grow row-text only-<?= $l ?>" name="rows[<?= e($k) ?>][text_<?= $l ?>]" rows="1" maxlength="500" aria-label="Toelichting" placeholder="Toelichting"><?= e($row["text_$l"]) ?></textarea>
        <?php endforeach; ?>
        <input class="in row-price" name="rows[<?= e($k) ?>][price]" value="<?= e(preg_replace('/^€\s*/u', '', $row['price'])) ?>" maxlength="50" aria-label="Prijs in euro" placeholder="Op aanvraag">
        <button type="button" class="icon" data-remove aria-label="Regel verwijderen"><?= ICONS['trash'] ?></button>
        <?php if (!$row['active']): ?>
            <label class="check row-hidden">
                <input type="hidden" name="rows[<?= e($k) ?>][hidden]" value="1">
                <input type="checkbox" name="rows[<?= e($k) ?>][show]" value="1"> Deze regel is verborgen. Weer tonen op de website
            </label>
        <?php endif; ?>
    </div>
    <?php
}

$emptyRow = ['id' => '__KEY__', 'title_nl' => '', 'title_en' => '', 'text_nl' => '', 'text_en' => '', 'price' => '', 'active' => 1];

$adminTitle = 'Prijzen';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <h1>Prijzen</h1>
    <span class="note" data-saved>Laatst opgeslagen <?= e(nl_date($page['updated_at'], true)) ?></span>
    <span class="note" data-changed hidden>Wijzigingen nog niet opgeslagen</span>
    <div class="buttons">
        <a class="btn" href="<?= e(page_url('prijzen', 'nl')) ?>" target="_blank" rel="noopener" data-saved-only>Voorbeeld</a>
        <button form="prices" class="btn solid">Opslaan</button>
    </div>
</header>
<?php lang_tabs(); ?>

<form method="post" action="<?= e(admin_url('prices.php')) ?>" id="prices" class="page-body narrow" autocomplete="off" data-warn<?= $errors === [] ? '' : ' data-dirty' ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="lang" value="<?= e(active_lang()) ?>">
    <?php foreach (['deleted_rows', 'deleted_groups'] as $name): ?>
        <?php foreach (post_ids($name) as $id): ?><input type="hidden" name="<?= $name ?>[]" value="<?= $id ?>"><?php endforeach; ?>
    <?php endforeach; ?>

    <?php show_messages($errors); ?>

    <div class="fields two">
        <?php foreach (LANGS as $l): ?>
            <label class="field only-<?= $l ?>">
                <span class="lbl">Tekst boven de prijzen</span>
                <textarea class="in grow" name="intro_<?= $l ?>" rows="1" maxlength="1000"><?= e($intro[$l]) ?></textarea>
            </label>
        <?php endforeach; ?>
        <label class="field">
            <span class="lbl">Prijs op de homepage ('Servicebeurt vanaf')</span>
            <select class="in" name="home_price" data-price-select>
                <?php foreach ($groups as $group): ?>
                    <?php foreach ($group['rows'] as $row): ?>
                        <option value="<?= e((string) $row['id']) ?>"<?= (string) $row['id'] === $homePrice ? ' selected' : '' ?>><?= e($row['title_nl']) ?></option>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <option value=""<?= $homePrice === '' ? ' selected' : '' ?>>Niet tonen</option>
            </select>
        </label>
    </div>

    <p class="note">Sleep ⋮⋮ om regels te verplaatsen. Laat je een prijs leeg, dan is hij op aanvraag.</p>

    <div class="groups" data-list="group">
        <?php foreach ($groups as $group): ?>
            <?php price_group($group); ?>
        <?php endforeach; ?>
    </div>

    <div><button type="button" class="btn" data-add="price-group" data-to="group">+ Groep toevoegen</button></div>

    <p class="note">De titel van de pagina en de tekst voor Google pas je aan bij <a href="<?= e(admin_url('page.php?key=prijzen')) ?>">de pagina Prijzen</a>.</p>
</form>

<template id="price-row"><?php price_row($emptyRow, '__PARENT__'); ?></template>
<template id="price-group"><?php price_group(['id' => '__KEY__', 'name_nl' => '', 'name_en' => '', 'rows' => []]); ?></template>
<?php require __DIR__ . '/_footer.php'; ?>
