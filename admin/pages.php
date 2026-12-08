<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require __DIR__ . '/_content.php';
require_login();

$adminTitle = 'Pagina\'s';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <h1>Pagina's</h1>
</header>

<div class="page-body">
    <?php show_messages(); ?>
    <p class="note">De pagina's liggen vast. Je past de tekst en foto's aan, niet de opmaak.</p>
    <?php require __DIR__ . '/_pages-table.php'; ?>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
