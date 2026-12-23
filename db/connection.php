<?php

require_once dirname(__DIR__) . '/auth/app_config.php';

$requestHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$isLocalRequest = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
$host = campusAppSetting('DB_HOST', $isLocalRequest ? '127.0.0.1' : '');
$dbname = campusAppSetting('DB_NAME', $isLocalRequest ? 'aclc_campus' : '');
$username = campusAppSetting('DB_USER', $isLocalRequest ? 'root' : '');
$password = campusAppSetting('DB_PASSWORD', $isLocalRequest ? '' : '');
$port = filter_var(campusAppSetting('DB_PORT', '3306'), FILTER_VALIDATE_INT);

if ($host === '' || $dbname === '' || $username === ''
    || (!$isLocalRequest && $password === '') || $port === false || $port < 1 || $port > 65535) {
    error_log('Database connection failed: configure DB_HOST, DB_NAME, DB_USER, DB_PASSWORD, and DB_PORT.');
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['error' => 'Database connection is not configured.']));
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        (string) $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $error) {
    error_log('Database connection failed: ' . $error->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['error' => 'Database connection failed. Check the hosting database settings.']));
}
