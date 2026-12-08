<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require_login();

$photo = db_one('SELECT * FROM photos WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
if ($photo === null) {
    flash('Deze foto bestaat niet meer.', 'error');
    redirect(admin_url('photos.php'));
}
$url = admin_url('photo.php?id=' . (int) $photo['id']);
$usedOn = photo_pages($photo['file']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete') {
        if ($usedOn !== []) {
            flash('Deze foto staat nog op: ' . implode(', ', $usedOn) . '. Haal hem daar eerst weg.', 'error');
            redirect($url);
        }
        db_run('DELETE FROM photos WHERE id = ?', [$photo['id']]);
        delete_upload($photo['file']);
        flash('De foto is verwijderd.');
        redirect(admin_url('photos.php'));
    }

    db_run('UPDATE photos SET alt_nl = ?, alt_en = ? WHERE id = ?', [post('alt_nl', 200), post('alt_en', 200), $photo['id']]);
    flash('De omschrijving is opgeslagen.');
    redirect($url);
}

$adminTitle = 'Foto';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <div>
        <a class="crumb" href="<?= e(admin_url('photos.php')) ?>">Foto's</a>
        <h1>Foto</h1>
    </div>
    <span class="note" data-saved>Toegevoegd op <?= e(nl_date($photo['created_at'])) ?></span>
    <span class="note" data-changed hidden>Wijzigingen nog niet opgeslagen</span>
    <div class="buttons">
        <button form="photo-form" class="btn solid">Opslaan</button>
    </div>
</header>

<div class="page-body editor">
    <div class="editor-main">
        <?php show_messages(); ?>
        <img class="photo-big" src="<?= e(upload_url($photo['file'])) ?>" alt="<?= e($photo['alt_nl']) ?>">

        <form method="post" action="<?= e($url) ?>" id="photo-form" class="block" autocomplete="off" data-warn>
            <?= csrf_field() ?>
            <strong>Wat zie je op de foto?</strong>
            <p class="note">Voor Google en voor bezoekers die de foto niet kunnen zien. Bijvoorbeeld: "Monteur werkt aan een Urban Arrow".</p>
            <label class="field">
                <span class="lbl">Omschrijving</span>
                <input class="in" name="alt_nl" value="<?= e($photo['alt_nl']) ?>" maxlength="200">
            </label>
            <label class="field">
                <span class="lbl">Omschrijving in het Engels</span>
                <input class="in" name="alt_en" value="<?= e($photo['alt_en']) ?>" maxlength="200">
            </label>
        </form>
    </div>

    <aside class="editor-side">
        <form method="get" action="<?= e(admin_url('page.php')) ?>" class="block soft">
            <strong>Op een pagina zetten</strong>
            <input type="hidden" name="photo" value="<?= (int) $photo['id'] ?>">
            <label class="field">
                <span class="lbl">Pagina</span>
                <select class="in" name="key">
                    <?php foreach (PAGE_NAMES as $key => $name): ?>
                        <option value="<?= e($key) ?>"><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn solid">Zet op de pagina</button>
        </form>

        <div class="block">
            <strong>Staat nu op</strong>
            <?php if ($usedOn === []): ?>
                <p class="note">Nog geen enkele pagina.</p>
            <?php else: ?>
                <ul class="versions">
                    <?php foreach ($usedOn as $key => $name): ?>
                        <li><a href="<?= e(admin_url('page.php?key=' . urlencode($key))) ?>"><?= e($name) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <?php if ($usedOn === []): ?>
            <form method="post" action="<?= e($url) ?>">
                <?= csrf_field() ?>
                <button class="btn danger" name="action" value="delete" data-confirm="Deze foto voorgoed verwijderen?">Foto verwijderen</button>
            </form>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
