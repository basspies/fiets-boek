<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require_login();

// Uploaden: het script in assets/js/admin.js stuurt hier steeds één foto naartoe en krijgt JSON terug.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    header('Content-Type: application/json; charset=utf-8');
    try {
        echo json_encode(add_photo($_FILES['photo'] ?? null));
    } catch (RuntimeException $ex) {
        http_response_code(422);
        echo json_encode(['error' => $ex->getMessage()]);
    }
    exit;
}

$photos = all_photos();

$adminTitle = 'Foto\'s';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <h1>Foto's</h1>
    <span class="note"><?= count($photos) === 1 ? '1 foto' : count($photos) . ' foto\'s' ?></span>
</header>

<div class="page-body">
    <?php show_messages(); ?>

    <div class="photos photos-large">
        <?php upload_button('Foto maken met camera', true); ?>
        <?php upload_button('+ Foto toevoegen'); ?>
        <?php foreach ($photos as $photo): ?>
            <?php $usedOn = implode(', ', photo_pages($photo['file'])); ?>
            <a class="photo" href="<?= e(admin_url('photo.php?id=' . (int) $photo['id'])) ?>">
                <img src="<?= e(upload_url($photo['file'])) ?>" alt="<?= e($photo['alt_nl'] ?: 'Foto van ' . nl_date($photo['created_at'])) ?>" loading="lazy">
                <span class="photo-label"><?= $usedOn === '' ? 'Nog niet op een pagina' : e($usedOn) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <p class="note" role="status" data-upload-status>JPG, PNG of WebP. Grote foto's worden vanzelf verkleind. Klik op een foto om hem op een pagina te zetten.</p>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
