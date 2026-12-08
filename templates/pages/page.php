<?php
/** @var array $page */
// Tijdelijke opmaak voor pagina's die nog geen eigen template in templates/pages/ hebben.
$image = upload_url($page['image']);
?>
<article class="wrap page">
    <h1><?= e(field($page, 'title')) ?></h1>
    <p class="lead"><?= e(field($page, 'intro')) ?></p>
    <?php if ($image): ?><img src="<?= e($image) ?>" alt=""><?php endif; ?>
    <?= text_to_html(field($page, 'body')) ?>
</article>
