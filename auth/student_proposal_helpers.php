<?php

function notifyStudentProposal(PDO $pdo, int $userId, int $proposalId, string $type, string $message, ?string $reminderDate = null): bool
{
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO proposal_notifications (user_id, proposal_id, notification_type, message, reminder_date)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $proposalId, $type, $message, $reminderDate]);
    return $stmt->rowCount() === 1;
}

function processStudentProposalDeadlines(PDO $pdo): array
{
    $escalated = 0;
    $reminded = 0;
    $pdo->beginTransaction();
    try {
        $due = $pdo->query("
            SELECT p.id, p.reviewer_id, p.event_name, p.deadline_at, u.full_name AS reviewer_name
            FROM student_proposals p
            JOIN users u ON u.id = p.reviewer_id
            WHERE p.status = 'pending_review' AND p.deadline_at <= NOW()
            FOR UPDATE
        ")->fetchAll(PDO::FETCH_ASSOC);

        $escalate = $pdo->prepare("
            UPDATE student_proposals
            SET status = 'escalated',
                escalation_reason = ?,
                escalated_at = NOW()
            WHERE id = ? AND status = 'pending_review'
        ");
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($due as $proposal) {
            $reason = 'Automatically escalated after the assigned reviewer did not address this proposal within 3 days.';
            $escalate->execute([$reason, $proposal['id']]);
            if ($escalate->rowCount() !== 1) {
                continue;
            }

            $message = 'Proposal "' . $proposal['event_name'] . '" was escalated after 3 days without review by ' . $proposal['reviewer_name'] . '.';
            foreach ($admins as $adminId) {
                notifyStudentProposal($pdo, (int) $adminId, (int) $proposal['id'], 'proposal_escalated', $message);
            }
            $studentQuery = $pdo->prepare('SELECT student_id FROM student_proposals WHERE id = ?');
            $studentQuery->execute([$proposal['id']]);
            $studentId = $studentQuery->fetchColumn();
            if ($studentId) {
                notifyStudentProposal($pdo, (int) $studentId, (int) $proposal['id'], 'proposal_escalated', 'Your proposal was sent to the administrator because ' . $proposal['reviewer_name'] . ' did not review it within 3 days.');
            }
            $escalated++;
        }

        if ((int) $pdo->query("SELECT HOUR(NOW())")->fetchColumn() >= 13) {
            $pending = $pdo->query("
                SELECT id, reviewer_id, event_name
                FROM student_proposals
                WHERE status = 'pending_review'
                  AND deadline_at > NOW()
                  AND created_at < TIMESTAMP(CURDATE(), '13:00:00')
                FOR UPDATE
            ")->fetchAll(PDO::FETCH_ASSOC);
            $today = $pdo->query('SELECT CURDATE()')->fetchColumn();
            foreach ($pending as $proposal) {
                $message = 'Reminder: review student proposal "' . $proposal['event_name'] . '". It will be escalated if it remains unaddressed for 3 days.';
                if (notifyStudentProposal($pdo, (int) $proposal['reviewer_id'], (int) $proposal['id'], 'proposal_reminder', $message, $today)) {
                    $reminded++;
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    return ['escalated' => $escalated, 'reminded' => $reminded];
}
