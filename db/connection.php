<?php

require_once dirname(__DIR__) . '/auth/app_config.php';

$requestHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$isLocalRequest = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
$localSetting = static function (string $name, string $fallback): string {
    $value = getenv($name);
    return $value === false || $value === '' ? $fallback : $value;
};

if ($isLocalRequest) {
    $host = $localSetting('DB_HOST', '127.0.0.1');
    $dbname = $localSetting('DB_NAME', 'aclc_campus');
    $username = $localSetting('DB_USER', 'root');
    $password = $localSetting('DB_PASSWORD', '');
    $portValue = $localSetting('DB_PORT', '3306');
} else {
    $host = campusAppSetting('DB_HOST');
    $dbname = campusAppSetting('DB_NAME');
    $username = campusAppSetting('DB_USER');
    $password = campusAppSetting('DB_PASSWORD');
    $portValue = campusAppSetting('DB_PORT', '3306');
}
$port = filter_var($portValue, FILTER_VALIDATE_INT);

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
