<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$url = getenv('MQTT_WS_URL');
$topic = getenv('MQTT_TOPIC') ?: 'campus/reservations/changed';
$parsedUrl = $url === false ? false : parse_url($url);

if ($url === false || $url === '') {
    echo json_encode(['success' => true, 'enabled' => false]);
    exit;
}

if (!$parsedUrl || !in_array($parsedUrl['scheme'] ?? '', ['ws', 'wss'], true)
    || empty($parsedUrl['host']) || isset($parsedUrl['user']) || isset($parsedUrl['pass'])
    || isset($parsedUrl['query']) || isset($parsedUrl['fragment'])
    || (isset($parsedUrl['port']) && ($parsedUrl['port'] < 1 || $parsedUrl['port'] > 65535))
    || !preg_match('/^[A-Za-z0-9/_-]+$/', $topic)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'The MQTT WebSocket configuration is invalid.']);
    exit;
}

echo json_encode([
    'success' => true,
    'enabled' => true,
    'url' => $url,
    'topic' => $topic
]);
