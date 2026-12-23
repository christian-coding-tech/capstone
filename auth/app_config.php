<?php

date_default_timezone_set('Asia/Manila');

function campusAppConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $configPath = dirname(__DIR__) . '/config.php';
    if (!is_file($configPath)) {
        $config = [];
        return $config;
    }

    $loadedConfig = require $configPath;
    $config = is_array($loadedConfig) ? $loadedConfig : [];
    return $config;
}

function campusAppSetting(string $name, string $fallback = ''): string
{
    $environmentValue = getenv($name);
    if ($environmentValue !== false && $environmentValue !== '') {
        return $environmentValue;
    }

    $value = campusAppConfig()[$name] ?? $fallback;
    return is_scalar($value) ? (string) $value : $fallback;
}
