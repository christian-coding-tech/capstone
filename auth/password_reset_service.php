<?php

require_once __DIR__ . '/password_helpers.php';

function createPasswordResetRequest(PDO $pdo, string $userId, string $email, ?DateTimeImmutable $now = null): ?array
{
    $userId = trim($userId);
    $email = trim($email);
    if ($userId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    $now = $now ?? new DateTimeImmutable('now');
    $nowString = $now->format('Y-m-d H:i:s');
    $lockClause = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $pdo->beginTransaction();

    try {
        $userQuery = $pdo->prepare(
            "SELECT id, email FROM users
             WHERE user_id = ? AND LOWER(email) = LOWER(?) AND status = 'active'
             LIMIT 1{$lockClause}"
        );
        $userQuery->execute([$userId, $email]);
        $user = $userQuery->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $pdo->commit();
            return null;
        }

        $recentQuery = $pdo->prepare(
            'SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at >= ?'
        );
        $recentQuery->execute([$user['id'], $now->modify('-1 hour')->format('Y-m-d H:i:s')]);
        if ((int) $recentQuery->fetchColumn() >= 3) {
            $pdo->commit();
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = $now->modify('+1 hour')->format('Y-m-d H:i:s');

        $invalidate = $pdo->prepare('UPDATE password_resets SET used = 1 WHERE user_id = ? AND used = 0');
        $invalidate->execute([$user['id']]);

        $insert = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token, expires_at, used, created_at)
             VALUES (?, ?, ?, 0, ?)'
        );
        $insert->execute([$user['id'], $tokenHash, $expiresAt, $nowString]);
        $pdo->commit();

        return ['email' => $user['email'], 'token' => $token, 'token_hash' => $tokenHash];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function invalidatePasswordResetToken(PDO $pdo, string $tokenHash): void
{
    $statement = $pdo->prepare('UPDATE password_resets SET used = 1 WHERE token = ? AND used = 0');
    $statement->execute([$tokenHash]);
}

function isPasswordResetTokenValid(PDO $pdo, string $token, ?DateTimeImmutable $now = null): bool
{
    if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
        return false;
    }

    $nowString = ($now ?? new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = $pdo->prepare(
        "SELECT 1 FROM password_resets r
         JOIN users u ON u.id = r.user_id
         WHERE r.token = ? AND r.used = 0 AND r.expires_at > ? AND u.status = 'active'
         LIMIT 1"
    );
    $statement->execute([hash('sha256', $token), $nowString]);

    return (bool) $statement->fetchColumn();
}

function completePasswordReset(PDO $pdo, string $token, string $password, ?DateTimeImmutable $now = null): bool
{
    if (!isValidResetPassword($password) || !preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
        return false;
    }

    $nowString = ($now ?? new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $lockClause = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            "SELECT r.user_id FROM password_resets r
             JOIN users u ON u.id = r.user_id
             WHERE r.token = ? AND r.used = 0 AND r.expires_at > ? AND u.status = 'active'
             LIMIT 1{$lockClause}"
        );
        $statement->execute([hash('sha256', $token), $nowString]);
        $userId = $statement->fetchColumn();
        if (!$userId) {
            $pdo->rollBack();
            return false;
        }

        $updatePassword = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND status = 'active'");
        $updatePassword->execute([hashAccountPassword($password), $userId]);
        if ($updatePassword->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }

        $invalidateTokens = $pdo->prepare('UPDATE password_resets SET used = 1 WHERE user_id = ? AND used = 0');
        $invalidateTokens->execute([$userId]);
        $pdo->commit();

        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function buildPasswordResetUrl(string $baseUrl, string $token): string
{
    $parts = parse_url($baseUrl);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        throw new InvalidArgumentException('APP_BASE_URL must be an absolute URL.');
    }

    $scheme = strtolower($parts['scheme']);
    $host = strtolower(trim($parts['host'], '[]'));
    $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    if (
        !in_array($scheme, ['https', 'http'], true)
        || ($scheme === 'http' && !$isLocalHost)
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
        || !preg_match('/\A[a-f0-9]{64}\z/i', $token)
    ) {
        throw new InvalidArgumentException('APP_BASE_URL or reset token is invalid.');
    }

    return rtrim($baseUrl, '/') . '/password_reset.php?token=' . rawurlencode($token);
}
