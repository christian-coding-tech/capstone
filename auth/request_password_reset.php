<?php
require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/password_reset_service.php';
require_once __DIR__ . '/password_reset_mailer.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function respondWithJson(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondWithJson(405, ['success' => false, 'message' => 'Invalid request.']);
}

if (!passwordResetMailerIsConfigured()) {
    error_log('Password reset requested but SMTP or APP_BASE_URL is not configured.');
    respondWithJson(503, [
        'success' => false,
        'message' => 'Password reset email is temporarily unavailable. Please contact an administrator.',
    ]);
}

try {
    $request = createPasswordResetRequest(
        $pdo,
        (string) ($_POST['user_id'] ?? ''),
        (string) ($_POST['email'] ?? '')
    );

    if ($request !== null) {
        try {
            $url = buildPasswordResetUrl(campusAppSetting('APP_BASE_URL'), $request['token']);
            sendPasswordResetEmail($request['email'], $url);
        } catch (Throwable $error) {
            invalidatePasswordResetToken($pdo, $request['token_hash']);
            error_log('Password reset email delivery failed: ' . get_class($error));
        }
    }
} catch (Throwable $error) {
    error_log('Password reset request failed: ' . get_class($error));
    respondWithJson(500, [
        'success' => false,
        'message' => 'Unable to process this request. Please try again later.',
    ]);
}

respondWithJson(200, [
    'success' => true,
    'message' => 'If an active account matches those details, reset instructions will be sent. If you do not receive an email, contact an administrator.',
]);
