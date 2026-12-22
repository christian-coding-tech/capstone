<?php

function activeCampusAccountId(PDO $pdo, array $session): ?int
{
    $accountId = (int) ($session['user_id'] ?? 0);
    $role = (string) ($session['role'] ?? '');
    if ($accountId < 1 || !in_array($role, ['admin', 'teacher', 'student'], true)) {
        return null;
    }

    $statement = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = ? AND status = 'active'");
    $statement->execute([$accountId, $role]);
    $activeId = $statement->fetchColumn();

    return $activeId === false ? null : (int) $activeId;
}

function campusEventPostUrl(?int $activeAccountId, int $eventId): ?string
{
    if ($activeAccountId === null || $activeAccountId < 1 || $eventId < 1) {
        return null;
    }

    return 'event_post.php?id=' . $eventId;
}
