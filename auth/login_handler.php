<?php
session_start();
require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/password_helpers.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$user_id  = trim($_POST['user_id'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if (!$user_id || !$password) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Invalid User ID or password.']);
    exit;
}

// Upgrade legacy plaintext passwords and outdated hashes after successful verification.
$passwordVerification = verifyAccountPassword($password, (string) $user['password']);
if (!$passwordVerification['valid']) {
    echo json_encode(['success' => false, 'message' => 'Invalid User ID or password.']);
    exit;
}

if ($passwordVerification['replacement'] !== null) {
    $passwordComparison = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
        ? 'BINARY password = BINARY ?'
        : 'password = ?';
    $updatePassword = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND {$passwordComparison}");
    $updatePassword->execute([$passwordVerification['replacement'], $user['id'], $user['password']]);
    if ($updatePassword->rowCount() !== 1) {
        $currentPassword = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $currentPassword->execute([$user['id']]);
        $currentHash = $currentPassword->fetchColumn();
        if ($currentHash === false || !password_verify($password, (string) $currentHash)) {
            echo json_encode(['success' => false, 'message' => 'Invalid User ID or password.']);
            exit;
        }
    }
}

if ($user['status'] === 'inactive') {
    echo json_encode(['success' => false, 'message' => 'Your account has not been activated yet. Please contact the admin.']);
    exit;
}

if ($user['status'] === 'deactivated') {
    echo json_encode(['success' => false, 'message' => 'Your account has been deactivated. Please contact the admin.']);
    exit;
}

$redirects = [
    'admin'   => 'admin.php',
    'teacher' => 'teacher.php',
    'student' => 'student.php',
];

if (!isset($redirects[$user['role']])) {
    echo json_encode(['success' => false, 'message' => 'This account has an invalid role.']);
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id']   = $user['id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['role']      = $user['role'];
$_SESSION['profile_image'] = $user['profile_image'] ?? null;
$_SESSION['profile_image_csrf'] = bin2hex(random_bytes(32));

$log = $pdo->prepare("INSERT INTO login_logs (user_id, action) VALUES (?, 'login')");
$log->execute([$user['id']]);

// Resolve the app's mount directory instead of assuming it is always /capstone.
$appBasePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/auth/login_handler.php')), '/\\');
$redirect = ($appBasePath !== '' ? $appBasePath : '') . '/' . $redirects[$user['role']];

echo json_encode(['success' => true, 'redirect' => $redirect]);
exit;
?>