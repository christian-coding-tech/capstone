<?php
require_once __DIR__ . '/db/connection.php';
require_once __DIR__ . '/auth/password_reset_service.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$token = (string) ($_GET['token'] ?? '');
$tokenRequested = $token !== '';
$tokenIsValid = $tokenRequested && isPasswordResetTokenValid($pdo, $token);
$initialMessage = $tokenRequested && !$tokenIsValid
    ? 'This reset link is invalid or expired. Request a new one below.'
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <link rel="stylesheet" href="css/login.css?v=<?= filemtime(__DIR__ . '/css/login.css') ?>">
    <link rel="stylesheet" href="css/system-ui.css?v=<?= filemtime(__DIR__ . '/css/system-ui.css') ?>">
    <link rel="stylesheet" href="css/password-reset.css?v=<?= filemtime(__DIR__ . '/css/password-reset.css') ?>">
    <title>Password reset · ACLC Fatima Campus</title>
</head>
<body>
    <div class="background-shape shape1"></div>
    <div class="background-shape shape2"></div>
    <main class="password-reset-shell">
        <a class="password-reset-back" href="index.php"><span aria-hidden="true">&larr;</span> Back to campus portal</a>
        <section class="password-reset-card" aria-labelledby="passwordResetTitle">
            <p class="password-reset-eyebrow">ACLC Fatima Campus</p>
            <h1 id="passwordResetTitle"><?= $tokenIsValid ? 'Choose a new password' : 'Reset your password' ?></h1>
            <p class="password-reset-intro">
                <?= $tokenIsValid
                    ? 'Choose a new password for your campus account.'
                    : 'Enter your campus user ID and the email address registered to your account.' ?>
            </p>
            <div class="password-reset-notice" id="passwordResetNotice" role="status" aria-live="polite" <?= $initialMessage === '' ? 'hidden' : '' ?>><?= htmlspecialchars($initialMessage, ENT_QUOTES, 'UTF-8') ?></div>

            <form class="password-reset-form" id="passwordResetRequestForm" action="auth/request_password_reset.php" method="post" <?= $tokenIsValid ? 'hidden' : '' ?>>
                <label for="resetUserId">Campus user ID</label>
                <input id="resetUserId" name="user_id" type="text" autocomplete="username" maxlength="50" required>
                <label for="resetEmail">Registered email address</label>
                <input id="resetEmail" name="email" type="email" autocomplete="email" maxlength="100" required>
                <button class="password-reset-submit" type="submit"><span>Send reset link</span></button>
                <p class="password-reset-help">If your account details match, instructions will be sent to your registered email.</p>
            </form>

            <?php if ($tokenIsValid): ?>
                <form class="password-reset-form" id="passwordResetCompleteForm" action="auth/complete_password_reset.php" method="post">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="newPassword">New password</label>
                    <input id="newPassword" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                    <label for="confirmPassword">Confirm new password</label>
                    <input id="confirmPassword" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                    <p class="password-reset-help">Use at least 12 characters and no more than 72 bytes. This link can be used once and expires in one hour.</p>
                    <button class="password-reset-submit" type="submit"><span>Update password</span></button>
                </form>
            <?php endif; ?>
            <a class="password-reset-login" href="index.php">Return to sign in</a>
        </section>
    </main>
    <script src="js/password_reset.js?v=<?= filemtime(__DIR__ . '/js/password_reset.js') ?>"></script>
</body>
</html>
