<?php

function hashAccountPassword(string $password): string
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Unable to secure the password.');
    }

    return $hash;
}

function verifyAccountPassword(string $password, string $storedPassword): array
{
    if (password_verify($password, $storedPassword)) {
        return [
            'valid' => true,
            'replacement' => password_needs_rehash($storedPassword, PASSWORD_DEFAULT)
                ? hashAccountPassword($password)
                : null,
        ];
    }

    if (password_get_info($storedPassword)['algo'] === null && hash_equals($storedPassword, $password)) {
        return ['valid' => true, 'replacement' => hashAccountPassword($password)];
    }

    return ['valid' => false, 'replacement' => null];
}

function isValidResetPassword(string $password): bool
{
    return mb_strlen($password, 'UTF-8') >= 12 && strlen($password) <= 72;
}
