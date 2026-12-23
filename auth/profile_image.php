<?php
session_start();
require_once __DIR__ . '/../db/connection.php';
header('Content-Type: application/json; charset=utf-8');

function respondProfileImage(bool $success, string $message, int $statusCode, ?string $profileImage = null): void
{
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'profile_image' => $profileImage,
    ]);
    exit;
}

$role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['user_id']) || !in_array($role, ['teacher', 'student'], true)) {
    respondProfileImage(false, 'Sign in as a teacher or student to change your profile image.', 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondProfileImage(false, 'Invalid request method.', 405);
}
$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || !isset($_SESSION['profile_image_csrf']) || !hash_equals($_SESSION['profile_image_csrf'], $csrfToken)) {
    respondProfileImage(false, 'Your session expired. Refresh the page and try again.', 403);
}

$file = $_FILES['profile_image'] ?? null;
if (!is_array($file)) {
    respondProfileImage(false, 'Choose an image to upload.', 400);
}
$uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
if ($uploadError !== UPLOAD_ERR_OK) {
    $message = in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        ? 'The image exceeds the upload limit. Choose a smaller image.'
        : ($uploadError === UPLOAD_ERR_NO_FILE ? 'Choose an image to upload.' : 'The image upload failed. Please try again.');
    respondProfileImage(false, $message, 400);
}
if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
    respondProfileImage(false, 'The image must be 5 MB or smaller.', 400);
}

$temporaryPath = $file['tmp_name'] ?? '';
if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
    respondProfileImage(false, 'The uploaded image could not be verified.', 400);
}
$imageInfo = @getimagesize($temporaryPath);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
$extensions = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
if ($imageInfo === false || !is_string($mime) || !isset($extensions[$mime]) || ($imageInfo['mime'] ?? '') !== $mime) {
    respondProfileImage(false, 'Upload a valid JPG, PNG, or WebP image.', 400);
}
if (($imageInfo[0] ?? 0) < 1 || ($imageInfo[1] ?? 0) < 1 || $imageInfo[0] * $imageInfo[1] > 25000000) {
    respondProfileImage(false, 'The image dimensions are too large.', 400);
}

$uploadDirectory = dirname(__DIR__) . '/uploads/profile_images';
if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
    error_log('Unable to create the profile image directory.');
    respondProfileImage(false, 'Profile image storage is unavailable. Please try again later.', 500);
}
$filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
$absolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
$relativePath = 'uploads/profile_images/' . $filename;
if (!move_uploaded_file($temporaryPath, $absolutePath)) {
    error_log('Unable to save an uploaded profile image.');
    respondProfileImage(false, 'Unable to save your profile image. Please try again.', 500);
}

try {
    $currentImageQuery = $pdo->prepare('SELECT profile_image FROM users WHERE id = ? AND role = ?');
    $currentImageQuery->execute([(int) $_SESSION['user_id'], $role]);
    $oldImage = $currentImageQuery->fetchColumn();
    if ($oldImage === false) {
        unlink($absolutePath);
        respondProfileImage(false, 'Your account could not be found. Sign in again and retry.', 401);
    }

    $update = $pdo->prepare('UPDATE users SET profile_image = ? WHERE id = ? AND role = ?');
    $update->execute([$relativePath, (int) $_SESSION['user_id'], $role]);
    if ($update->rowCount() !== 1) {
        unlink($absolutePath);
        respondProfileImage(false, 'Your profile image was not saved. Please try again.', 500);
    }
} catch (PDOException $error) {
    unlink($absolutePath);
    error_log('Profile image database update failed: ' . $error->getMessage());
    respondProfileImage(false, 'Unable to save your profile image. Please try again later.', 500);
}

$_SESSION['profile_image'] = $relativePath;
if (is_string($oldImage) && preg_match('~\Auploads/profile_images/[a-f0-9]{32}\.(?:jpg|png|webp)\z~', $oldImage)) {
    $oldPath = $uploadDirectory . DIRECTORY_SEPARATOR . basename($oldImage);
    if (is_file($oldPath) && !unlink($oldPath)) {
        error_log('Unable to remove a replaced profile image: ' . $oldPath);
    }
}

respondProfileImage(true, 'Profile image updated.', 200, $relativePath);
