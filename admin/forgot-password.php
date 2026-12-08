<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

if (current_user()) {
    redirect(admin_url());
}

ensure_password_resets_table();

$sent = false;
$devLink = null; // alleen bij lokaal ontwikkelen (mail-methode 'log')
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = post('email', 190);

    $user = filter_var($email, FILTER_VALIDATE_EMAIL)
        ? db_one('SELECT id, email FROM users WHERE email = ?', [$email])
        : null;

    if ($user) {
        $recent = db_one(
            'SELECT id FROM password_resets WHERE user_id = ? AND used_at IS NULL AND created_at > ?',
            [$user['id'], date('Y-m-d H:i:s', time() - RESET_COOLDOWN_MINUTES * 60)]
        );

        if (!$recent) {
            $token = bin2hex(random_bytes(32));
            db_run(
                'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)',
                [$user['id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + RESET_MINUTES * 60), date('Y-m-d H:i:s')]
            );

            $link = absolute_url(admin_url('reset-password.php?token=' . $token));
            $body = "Hallo,\n\n"
                . "Er is gevraagd om het wachtwoord van het beheer van Bakfietsgarage Amersfoort opnieuw in te stellen.\n\n"
                . "Klik op deze link om een nieuw wachtwoord te kiezen:\n$link\n\n"
                . 'De link is ' . RESET_MINUTES . " minuten geldig en werkt maar één keer.\n\n"
                . "Heb je dit niet zelf aangevraagd? Dan kun je deze e-mail negeren. Je wachtwoord blijft hetzelfde.\n";

            send_mail($user['email'], 'Wachtwoord opnieuw instellen', $body);

            if (mail_method() === 'log') {
                $devLink = $link;
            }
        }
    } else {
        sleep(1); // zelfde wachttijd, zodat je niet kunt zien of een e-mailadres bestaat
    }

    // Altijd dezelfde melding, of het e-mailadres nu bestaat of niet.
    $sent = true;
}

$adminTitle = 'Wachtwoord vergeten';
require __DIR__ . '/_header.php';
?>
<div class="login-box">
    <span class="logo">Bakfietsgarage<span>Amersfoort</span></span>
    <h1>Wachtwoord vergeten</h1>
    <?php if ($sent): ?>
        <p class="flash flash-success" role="status">
            Als dit e-mailadres bij ons bekend is, krijg je binnen een paar minuten een e-mail met een link om een nieuw wachtwoord te kiezen.
            Kijk ook in je spammap.
        </p>
        <?php if ($devLink): ?>
            <p class="flash dev-note">
                <strong>Alleen lokaal:</strong> er wordt geen echte e-mail verstuurd. De mail staat in <code>database/mail.log</code>.<br>
                <a href="<?= e($devLink) ?>">Open de resetlink</a>
            </p>
        <?php endif; ?>
    <?php else: ?>
        <form method="post" class="group">
            <?= csrf_field() ?>
            <p class="note">Vul je e-mailadres in. Je krijgt een e-mail met een link om een nieuw wachtwoord te kiezen.</p>
            <label class="field">
                <span class="lbl">E-mailadres</span>
                <input class="in" type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username">
            </label>
            <button type="submit" class="btn solid">Stuur resetlink</button>
        </form>
    <?php endif; ?>
    <p class="login-links"><a href="<?= e(admin_url('login.php')) ?>">Terug naar inloggen</a></p>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
