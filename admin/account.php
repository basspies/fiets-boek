<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$user = require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = $_POST['form'] ?? '';

    if ($form === 'name') {
        db_run('UPDATE users SET name = ? WHERE id = ?', [post('name', 100), $user['id']]);
        flash('Je naam is opgeslagen.');
        redirect(admin_url('account.php'));
    }

    if ($form === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $repeat = (string) ($_POST['repeat_password'] ?? '');
        $hash = db_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']])['password_hash'] ?? '';

        if (!password_verify($current, $hash)) {
            $errors[] = 'Het huidige wachtwoord klopt niet.';
        } elseif (strlen($new) < 10) {
            $errors[] = 'Het nieuwe wachtwoord moet minimaal 10 tekens hebben.';
        } elseif ($new !== $repeat) {
            $errors[] = 'De twee nieuwe wachtwoorden zijn niet hetzelfde.';
        } else {
            db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Wachtwoord gewijzigd.');
            redirect(admin_url('account.php'));
        }
    }
}

$adminTitle = 'Mijn account';
require __DIR__ . '/_header.php';
?>
<header class="page-head">
    <h1>Mijn account</h1>
    <span class="note"><?= e($user['email']) ?></span>
</header>

<div class="page-body narrow">
    <?php show_messages($errors); ?>

    <form method="post" class="group">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="name">
        <h2>Naam</h2>
        <label class="field">
            <span class="lbl">Je naam (zo zie je wie een pagina heeft gewijzigd)</span>
            <input class="in" name="name" value="<?= e($user['name']) ?>" maxlength="100" autocomplete="name">
        </label>
        <div><button class="btn solid">Naam opslaan</button></div>
    </form>

    <form method="post" class="group">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="password">
        <h2>Wachtwoord wijzigen</h2>
        <label class="field">
            <span class="lbl">Huidig wachtwoord</span>
            <input class="in" type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label class="field">
            <span class="lbl">Nieuw wachtwoord (minimaal 10 tekens)</span>
            <input class="in" type="password" name="new_password" required minlength="10" autocomplete="new-password">
        </label>
        <label class="field">
            <span class="lbl">Herhaal nieuw wachtwoord</span>
            <input class="in" type="password" name="repeat_password" required minlength="10" autocomplete="new-password">
        </label>
        <div><button class="btn solid">Wachtwoord wijzigen</button></div>
    </form>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
