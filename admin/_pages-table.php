<?php
// Tabel met alle pagina's, voor het overzicht (index.php) en het scherm Pagina's (pages.php).
$pages = array_column(db_all('SELECT * FROM pages'), null, 'page_key');
?>
<table class="table">
    <thead>
        <tr>
            <th>Pagina</th>
            <th>Laatst gewijzigd</th>
            <th>Engels</th>
            <th><span class="sr-only">Actie</span></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach (array_intersect_key(PAGE_NAMES, $pages) as $key => $name): ?>
            <tr>
                <td>
                    <strong><?= e($name) ?></strong>
                    <?php if ($pages[$key]['draft'] !== null): ?><span class="note">Wijzigingen nog niet gepubliceerd</span><?php endif; ?>
                </td>
                <td data-label="Laatst gewijzigd"><?= e(nl_date($pages[$key]['updated_at'])) ?></td>
                <td data-label="Engels"><?= page_is_translated($pages[$key]) ? 'Compleet' : '<b>Vertaling ontbreekt</b>' ?></td>
                <td class="table-action"><a href="<?= e(page_edit_url($key)) ?>">Bewerken<span class="sr-only"> van <?= e($name) ?></span></a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
