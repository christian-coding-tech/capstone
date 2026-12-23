<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$url = getenv('MQTT_WS_URL');
$requestHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$isLocalRequest = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
$enabled = $url !== false && $url !== '';

if (!$enabled && $isLocalRequest) {
    $url = 'ws://localhost:9001';
    $enabled = true;
}

$topic = getenv('MQTT_TOPIC') ?: 'campus/reservations/changed';

if (!$enabled) {
    echo json_encode(['success' => true, 'enabled' => false, 'url' => '', 'topic' => $topic]);
    exit;
}

$parsedUrl = parse_url($url);

if (!$parsedUrl || !in_array($parsedUrl['scheme'] ?? '', ['ws', 'wss'], true)
    || empty($parsedUrl['host']) || isset($parsedUrl['user']) || isset($parsedUrl['pass'])
    || isset($parsedUrl['query']) || isset($parsedUrl['fragment'])
    || (isset($parsedUrl['port']) && ($parsedUrl['port'] < 1 || $parsedUrl['port'] > 65535))
    || !preg_match('~^[A-Za-z0-9/_-]+$~', $topic)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'The MQTT WebSocket configuration is invalid.']);
    exit;
}

echo json_encode([
    'success' => true,
    'enabled' => $enabled,
    'url' => $url,
    'topic' => $topic
]);
