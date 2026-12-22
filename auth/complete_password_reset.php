<?php
require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/password_reset_service.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function respondWithResetJson(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondWithResetJson(405, ['success' => false, 'message' => 'Invalid request.']);
}

$token = (string) ($_POST['token'] ?? '');
$password = (string) ($_POST['password'] ?? '');
$confirmation = (string) ($_POST['password_confirmation'] ?? '');
if (!hash_equals($password, $confirmation)) {
    respondWithResetJson(400, ['success' => false, 'message' => 'The passwords do not match.']);
}

if (!isValidResetPassword($password)) {
    respondWithResetJson(400, [
        'success' => false,
        'message' => 'Choose a password with at least 12 characters and no more than 72 bytes.',
    ]);
}

try {
    if (!completePasswordReset($pdo, $token, $password)) {
        respondWithResetJson(400, [
            'success' => false,
            'message' => 'This reset link is invalid or expired. Request a new one.',
        ]);
    }
} catch (Throwable $error) {
    error_log('Password reset completion failed: ' . get_class($error));
    respondWithResetJson(500, [
        'success' => false,
        'message' => 'Unable to update your password. Please try again later.',
    ]);
}

respondWithResetJson(200, [
    'success' => true,
    'message' => 'Your password has been updated. You can now sign in.',
]);
