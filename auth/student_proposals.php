<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');
set_exception_handler(static function (Throwable $error): void {
    error_log('Student proposal API failed: ' . $error->getMessage());
    $sqlState = $error instanceof PDOException
        ? (string) ($error->errorInfo[0] ?? $error->getCode())
        : '';
    $missingProposalSchema = in_array($sqlState, ['42S02', '42S22'], true);
    http_response_code($missingProposalSchema ? 503 : 500);
    echo json_encode([
        'success' => false,
        'message' => $missingProposalSchema
            ? 'The database schema required for student proposals is missing or out of date. Run db/student_proposals_migration.sql and the applicable migrations listed in README.md.'
            : 'The proposal request could not be completed. Check the server error log for details.'
    ]);
});
session_start();
require_once '../db/connection.php';
require_once 'student_proposal_helpers.php';
require_once 'mqtt_helper.php';

$role = $_SESSION['role'] ?? '';
$userId = (int) ($_SESSION['user_id'] ?? 0);
if (!$userId || !in_array($role, ['student', 'teacher', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

function proposalResponse(bool $success, string $message, int $status = 200, ?string $warning = null): void
{
    http_response_code($status);
    $response = ['success' => $success, 'message' => $message];
    if ($warning !== null) $response['warning'] = $warning;
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = trim($_GET['action'] ?? 'list');
    if ($action === 'directory' && $role === 'student') {
        $teachers = $pdo->query("SELECT id, full_name, department FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
        $venues = $pdo->query('SELECT id, name FROM venues ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'teachers' => $teachers, 'venues' => $venues]);
        exit;
    }

    if ($action !== 'list') {
        proposalResponse(false, 'Invalid request.', 400);
    }

    $sql = "
        SELECT p.id, p.student_id, p.reviewer_id, p.reviewer_type, p.event_name, p.date_of_use,
               p.time_start, p.time_end, p.proposal_pdf, p.status, p.created_at, p.deadline_at,
               p.reviewer_reason, p.escalation_reason, p.resolution_reason, p.reservation_id,
               v.name AS venue_name, student.full_name AS student_name, student.course AS student_course,
               student.department AS student_department, reviewer.full_name AS reviewer_name
        FROM student_proposals p
        JOIN venues v ON v.id = p.venue_id
        JOIN users student ON student.id = p.student_id
        JOIN users reviewer ON reviewer.id = p.reviewer_id
    ";
    $params = [];
    if ($role === 'student') {
        $sql .= ' WHERE p.student_id = ?';
        $params[] = $userId;
    } elseif ($role === 'teacher') {
        $sql .= " WHERE p.reviewer_id = ? AND p.status = 'pending_review'";
        $params[] = $userId;
    } else {
        $sql .= " WHERE p.status IN ('submitted_admin', 'escalated')";
    }
    $sql .= ' ORDER BY p.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    proposalResponse(false, 'Invalid request.', 405);
}

$action = trim($_POST['action'] ?? '');
if ($role === 'student' && $action === 'submit') {
    $eventName = trim($_POST['event_name'] ?? '');
    $reviewerType = trim($_POST['reviewer_type'] ?? '');
    $reviewerId = filter_var($_POST['reviewer_id'] ?? null, FILTER_VALIDATE_INT);
    $venueId = filter_var($_POST['venue_id'] ?? null, FILTER_VALIDATE_INT);
    $dateOfUse = trim($_POST['date_of_use'] ?? '');
    $timeStart = trim($_POST['time_start'] ?? '');
    $timeEnd = trim($_POST['time_end'] ?? '');
    $reviewerTypes = ['adviser', 'department_head', 'subject_teacher'];
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateOfUse);
    $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $dateOfUse . ' ' . $timeStart);

    if ($eventName === '' || strlen($eventName) > 100 || !$reviewerId || !$venueId
        || !in_array($reviewerType, $reviewerTypes, true)
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeStart) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeEnd)
        || !$date || $date->format('Y-m-d') !== $dateOfUse
        || !$startsAt || $startsAt <= new DateTimeImmutable('now')
        || $timeStart >= $timeEnd) {
        proposalResponse(false, 'Enter a valid event, venue, future date, time range, and reviewing teacher.', 400);
    }

    $reviewerCheck = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'");
    $reviewerCheck->execute([$reviewerId]);
    $reviewer = $reviewerCheck->fetch(PDO::FETCH_ASSOC);
    $venueCheck = $pdo->prepare('SELECT id FROM venues WHERE id = ?');
    $venueCheck->execute([$venueId]);
    if (!$reviewer || !$venueCheck->fetchColumn()) {
        proposalResponse(false, 'Select an active teacher and a valid venue.', 400);
    }

    $proposalPdf = null;
    if (isset($_FILES['proposal_pdf']) && $_FILES['proposal_pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['proposal_pdf'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024
            || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
            proposalResponse(false, 'Upload a PDF no larger than 5MB.', 400);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($mime !== 'application/pdf') {
            proposalResponse(false, 'The uploaded file must be a valid PDF.', 400);
        }
        $proposalPdf = bin2hex(random_bytes(16)) . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], '../uploads/proposals/' . $proposalPdf)) {
            proposalResponse(false, 'The proposal PDF could not be saved.', 500);
        }
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO student_proposals
                (student_id, reviewer_id, reviewer_type, venue_id, event_name, date_of_use, time_start, time_end, proposal_pdf, deadline_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 3 DAY))
        ");
        $stmt->execute([$userId, $reviewerId, $reviewerType, $venueId, $eventName, $dateOfUse, $timeStart, $timeEnd, $proposalPdf]);
        $proposalId = (int) $pdo->lastInsertId();
        notifyStudentProposal($pdo, $reviewerId, $proposalId, 'proposal_received', 'A student submitted "' . $eventName . '" for your review.');
        $pdo->commit();
        $published = publishCampusUpdate();
        proposalResponse(
            true,
            'Proposal submitted to ' . $reviewer['full_name'] . ' for review.',
            200,
            $published ? null : 'The MQTT update could not be sent; other pages will use periodic refresh.'
        );
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($proposalPdf && is_file('../uploads/proposals/' . $proposalPdf)) {
            unlink('../uploads/proposals/' . $proposalPdf);
        }
        error_log('Student proposal submission failed: ' . $error->getMessage());
        proposalResponse(false, 'The proposal could not be submitted. Please try again.', 500);
    }
}

$proposalId = filter_var($_POST['proposal_id'] ?? null, FILTER_VALIDATE_INT);
if (!$proposalId) {
    proposalResponse(false, 'Invalid proposal.', 400);
}

if ($role === 'teacher' && in_array($action, ['forward', 'reject'], true)) {
    $reason = trim($_POST['reason'] ?? '');
    if ($action === 'reject' && $reason === '') {
        proposalResponse(false, 'A reason is required to reject a proposal.', 400);
    }
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare("SELECT student_id, event_name FROM student_proposals WHERE id = ? AND reviewer_id = ? AND status = 'pending_review' FOR UPDATE");
        $find->execute([$proposalId, $userId]);
        $proposal = $find->fetch(PDO::FETCH_ASSOC);
        if (!$proposal) {
            $pdo->rollBack();
            proposalResponse(false, 'This proposal is no longer awaiting your review.', 409);
        }
        if ($action === 'forward') {
            $update = $pdo->prepare("UPDATE student_proposals SET status = 'submitted_admin', reviewed_at = NOW() WHERE id = ?");
            $update->execute([$proposalId]);
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $adminId) {
                notifyStudentProposal($pdo, (int) $adminId, $proposalId, 'proposal_forwarded', 'A teacher forwarded "' . $proposal['event_name'] . '" for administrator review.');
            }
            notifyStudentProposal($pdo, (int) $proposal['student_id'], $proposalId, 'proposal_forwarded', 'Your proposal was reviewed and sent to the administrator.');
        } else {
            $update = $pdo->prepare("UPDATE student_proposals SET status = 'rejected', reviewer_reason = ?, reviewed_at = NOW(), resolved_at = NOW() WHERE id = ?");
            $update->execute([$reason, $proposalId]);
            notifyStudentProposal($pdo, (int) $proposal['student_id'], $proposalId, 'proposal_rejected', 'Your proposal was rejected by the reviewing teacher: ' . $reason);
        }
        $pdo->commit();
        $published = publishCampusUpdate();
        proposalResponse(
            true,
            $action === 'forward' ? 'Proposal sent to the administrator.' : 'Proposal rejected.',
            200,
            $published ? null : 'The MQTT update could not be sent; other pages will use periodic refresh.'
        );
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Student proposal review failed: ' . $error->getMessage());
        proposalResponse(false, 'The proposal could not be updated. Please try again.', 500);
    }
}

if ($role === 'admin' && in_array($action, ['approve', 'reject'], true)) {
    $reason = trim($_POST['reason'] ?? '');
    if ($action === 'reject' && $reason === '') {
        proposalResponse(false, 'A reason is required to reject a proposal.', 400);
    }
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare("
            SELECT p.*
            FROM student_proposals p
            WHERE p.id = ? AND p.status IN ('submitted_admin', 'escalated')
            FOR UPDATE
        ");
        $find->execute([$proposalId]);
        $proposal = $find->fetch(PDO::FETCH_ASSOC);
        if (!$proposal) {
            $pdo->rollBack();
            proposalResponse(false, 'This proposal is no longer awaiting administrator review.', 409);
        }

        if ($action === 'approve') {
            $startsAt = new DateTimeImmutable($proposal['date_of_use'] . ' ' . $proposal['time_start']);
            if ($startsAt <= new DateTimeImmutable('now')) {
                $pdo->rollBack();
                proposalResponse(false, 'This proposal date and time have passed. Reject it with an explanation.', 409);
            }
            $venueLock = $pdo->prepare('SELECT id FROM venues WHERE id = ? FOR UPDATE');
            $venueLock->execute([$proposal['venue_id']]);
            $conflict = $pdo->prepare("
                SELECT id FROM reservations
                WHERE venue_id = ? AND date_of_use = ? AND status = 'approved'
                  AND time_start < ? AND time_end > ?
                LIMIT 1 FOR UPDATE
            ");
            $conflict->execute([$proposal['venue_id'], $proposal['date_of_use'], $proposal['time_end'], $proposal['time_start']]);
            if ($conflict->fetchColumn()) {
                $pdo->rollBack();
                proposalResponse(false, 'This venue has an approved booking at that time. Reject the proposal with an explanation or contact the student to revise it.', 409);
            }
            $reservation = $pdo->prepare("
                INSERT INTO reservations
                    (teacher_id, venue_id, event_name, target_course, target_department, attendees_seeded,
                     date_of_use, time_start, time_end, proposal_pdf, status, is_read, approved_by, approved_at)
                VALUES (?, ?, ?, NULL, NULL, 1, ?, ?, ?, ?, 'approved', 0, ?, NOW())
            ");
            $reservation->execute([
                $proposal['reviewer_id'], $proposal['venue_id'], $proposal['event_name'],
                $proposal['date_of_use'], $proposal['time_start'], $proposal['time_end'],
                $proposal['proposal_pdf'], $userId
            ]);
            $reservationId = (int) $pdo->lastInsertId();
            $update = $pdo->prepare("UPDATE student_proposals SET status = 'approved', reservation_id = ?, resolution_reason = 'Approved by administrator.', resolved_at = NOW() WHERE id = ?");
            $update->execute([$reservationId, $proposalId]);
            notifyStudentProposal($pdo, (int) $proposal['student_id'], $proposalId, 'proposal_approved', 'Your proposal was approved and the venue reservation is confirmed.');
        } else {
            $update = $pdo->prepare("UPDATE student_proposals SET status = 'rejected', resolution_reason = ?, resolved_at = NOW() WHERE id = ?");
            $update->execute([$reason, $proposalId]);
            notifyStudentProposal($pdo, (int) $proposal['student_id'], $proposalId, 'proposal_rejected', 'Your proposal was rejected by the administrator: ' . $reason);
        }
        $pdo->commit();
        $published = publishCampusUpdate();
        proposalResponse(
            true,
            $action === 'approve' ? 'Proposal approved and reservation confirmed.' : 'Proposal rejected.',
            200,
            $published ? null : 'The MQTT update could not be sent; other pages will use periodic refresh.'
        );
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Student proposal administration failed: ' . $error->getMessage());
        proposalResponse(false, 'The proposal could not be updated. Please try again.', 500);
    }
}

proposalResponse(false, 'Unauthorized or invalid action.', 403);
