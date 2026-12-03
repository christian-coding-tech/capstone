<?php

function publishCampusUpdate(): bool
{
    $wsUrl = getenv('MQTT_WS_URL');
    $username = getenv('MQTT_USERNAME');
    $password = getenv('MQTT_PASSWORD');
    $topic = getenv('MQTT_TOPIC') ?: 'campus/reservations/changed';
    $host = getenv('MQTT_HOST') ?: '127.0.0.1';
    $port = getenv('MQTT_PORT') ?: '1883';
    $publisher = getenv('MQTT_PUBLISHER_BIN') ?: 'mosquitto_pub';
    $parsedWsUrl = $wsUrl === false ? false : parse_url($wsUrl);

    if ($wsUrl === false || $wsUrl === '' || !$parsedWsUrl
        || !in_array($parsedWsUrl['scheme'] ?? '', ['ws', 'wss'], true)
        || empty($parsedWsUrl['host']) || isset($parsedWsUrl['user']) || isset($parsedWsUrl['pass'])
        || isset($parsedWsUrl['query']) || isset($parsedWsUrl['fragment'])
        || (isset($parsedWsUrl['port']) && ($parsedWsUrl['port'] < 1 || $parsedWsUrl['port'] > 65535))
        || $username === false || $username === ''
        || $password === false || $password === '' || !preg_match('/^[A-Za-z0-9/_-]+$/', $topic)
        || !ctype_digit((string) $port) || (int) $port < 1 || (int) $port > 65535) {
        error_log('MQTT publish skipped: configure the WebSocket URL, publisher credentials, topic, and valid broker port.');
        return false;
    }

    if (!function_exists('proc_open')) {
        error_log('MQTT publish failed: PHP proc_open is unavailable.');
        return false;
    }

    $payload = json_encode(['type' => 'campus.changed', 'sent_at' => gmdate(DATE_ATOM)]);
    if ($payload === false) {
        error_log('MQTT publish failed: event payload could not be encoded.');
        return false;
    }

    $command = [
        $publisher,
        '-h', $host,
        '-p', (string) $port,
        '-t', $topic,
        '-m', $payload,
        '-q', '1',
        '-W', '5',
        '-u', $username,
        '-P', $password
    ];
    $pipes = [];

    try {
        $process = @proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ], $pipes);
        if (!is_resource($process)) {
            error_log('MQTT publish failed: mosquitto_pub could not be started. Check MQTT_PUBLISHER_BIN and Apache permissions.');
            return false;
        }

        fclose($pipes[0]);
        stream_set_timeout($pipes[1], 7);
        stream_set_timeout($pipes[2], 7);
        stream_get_contents($pipes[1]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            $errorOutput = str_replace($password, '[redacted]', trim($errorOutput));
            error_log('MQTT publish failed (exit ' . $exitCode . '): ' . $errorOutput);
            return false;
        }

        return true;
    } catch (Throwable $error) {
        error_log('MQTT publish failed: ' . $error->getMessage());
        return false;
    }
}
