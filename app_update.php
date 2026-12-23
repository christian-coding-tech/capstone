<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

require_once __DIR__ . '/db/connection.php';

try {
    $statement = $pdo->query(
        'SELECT version_code, version_name, apk_path, release_notes
         FROM app_releases
         WHERE is_active = 1
         ORDER BY version_code DESC
         LIMIT 1'
    );
    $release = $statement->fetch();
} catch (PDOException $error) {
    error_log('App update lookup failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'App update information is unavailable.']);
    exit;
}

if (!$release) {
    echo json_encode(['available' => false]);
    exit;
}

$apkPath = (string) $release['apk_path'];
if (!preg_match('/\Adownloads\/[A-Za-z0-9._-]+\.apk\z/D', $apkPath)) {
    error_log('App update lookup failed: invalid APK path in app_releases.');
    http_response_code(500);
    echo json_encode(['error' => 'App update information is invalid.']);
    exit;
}

echo json_encode([
    'available' => true,
    'version_code' => (int) $release['version_code'],
    'version_name' => (string) $release['version_name'],
    'apk_path' => $apkPath,
    'release_notes' => (string) ($release['release_notes'] ?? ''),
], JSON_UNESCAPED_SLASHES);
