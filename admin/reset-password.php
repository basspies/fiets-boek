<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

ensure_password_resets_table();

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$reset = find_password_reset($token);
$errors = [];

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = (string) ($_POST['new_password'] ?? '');
    $repeat = (string) ($_POST['repeat_password'] ?? '');

    if (strlen($new) < 10) {
        $errors[] = 'Het nieuwe wachtwoord moet minimaal 10 tekens hebben.';
    } elseif ($new !== $repeat) {
        $errors[] = 'De twee wachtwoorden zijn niet hetzelfde.';
    } else {
        $now = date('Y-m-d H:i:s');
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $reset['user_id']]);
        // Deze link en alle andere openstaande links van dit account ongeldig maken.
        db_run('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [$now, $reset['user_id']]);
        db_run('DELETE FROM login_attempts WHERE ip = ?', [$_SERVER['REMOTE_ADDR'] ?? 'onbekend']);

        // Eventuele oude sessie afsluiten; de gebruiker logt opnieuw in met het nieuwe wachtwoord.
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Je wachtwoord is gewijzigd. Je kunt nu inloggen met je nieuwe wachtwoord.');
        redirect(admin_url('login.php'));
    }
}

$adminTitle = 'Nieuw wachtwoord';
require __DIR__ . '/_header.php';
?>
<div class="login-box">
    <span class="logo">Bakfietsgarage<span>Amersfoort</span></span>
    <h1>Nieuw wachtwoord</h1>
    <?php if (!$reset): ?>
        <p class="flash flash-error" role="alert">
            Deze link is ongeldig of verlopen. Vraag een nieuwe link aan.
        </p>
        <p class="login-links"><a href="<?= e(admin_url('forgot-password.php')) ?>">Nieuwe resetlink aanvragen</a></p>
    <?php else: ?>
        <?php foreach ($errors as $error): ?>
            <p class="flash flash-error" role="alert"><?= e($error) ?></p>
        <?php endforeach; ?>
        <form method="post" class="group">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <p class="note">Nieuw wachtwoord voor <?= e($reset['email']) ?></p>
            <label class="field">
                <span class="lbl">Nieuw wachtwoord (minimaal 10 tekens)</span>
                <input class="in" type="password" name="new_password" required minlength="10" autofocus autocomplete="new-password">
            </label>
            <label class="field">
                <span class="lbl">Herhaal nieuw wachtwoord</span>
                <input class="in" type="password" name="repeat_password" required minlength="10" autocomplete="new-password">
            </label>
            <button type="submit" class="btn solid">Wachtwoord opslaan</button>
        </form>
    <?php endif; ?>
    <p class="login-links"><a href="<?= e(admin_url('login.php')) ?>">Terug naar inloggen</a></p>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
