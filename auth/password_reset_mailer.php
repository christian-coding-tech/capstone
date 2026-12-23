<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/app_config.php';

use PHPMailer\PHPMailer\PHPMailer;

function passwordResetMailerIsConfigured(): bool
{
    foreach (['SMTP_HOST', 'SMTP_USERNAME', 'SMTP_PASSWORD', 'SMTP_FROM_EMAIL', 'APP_BASE_URL'] as $name) {
        if (trim(campusAppSetting($name)) === '') {
            return false;
        }
    }

    return filter_var(campusAppSetting('SMTP_FROM_EMAIL'), FILTER_VALIDATE_EMAIL) !== false;
}

function sendPasswordResetEmail(string $recipient, string $resetUrl): void
{
    $encryption = strtolower(campusAppSetting('SMTP_ENCRYPTION', 'tls'));
    if (!in_array($encryption, ['tls', 'ssl'], true)) {
        throw new RuntimeException('SMTP_ENCRYPTION must be tls or ssl.');
    }

    $port = filter_var(campusAppSetting('SMTP_PORT', '587'), FILTER_VALIDATE_INT);
    if ($port === false || $port < 1 || $port > 65535) {
        throw new RuntimeException('SMTP_PORT is invalid.');
    }

    $fromEmail = campusAppSetting('SMTP_FROM_EMAIL');
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('A valid sender and recipient email are required.');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = campusAppSetting('SMTP_HOST');
    $mail->SMTPAuth = true;
    $mail->Username = campusAppSetting('SMTP_USERNAME');
    $mail->Password = campusAppSetting('SMTP_PASSWORD');
    $mail->Port = $port;
    $mail->SMTPSecure = $encryption === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Timeout = 10;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->setFrom($fromEmail, campusAppSetting('SMTP_FROM_NAME', 'ACLC Fatima Campus'));
    $mail->addAddress($recipient);
    $mail->Subject = 'Reset your ACLC Fatima Campus password';
    $mail->Body = "Use this one-time link to reset your password:\n\n{$resetUrl}\n\n"
        . "The link expires in one hour. If you did not request a reset, you can ignore this email.";
    $mail->AltBody = $mail->Body;
    $mail->send();
}
