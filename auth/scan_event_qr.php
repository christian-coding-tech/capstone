<?php
session_start();
require_once '../db/connection.php';
require_once 'event_helpers.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['teacher', 'student'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$token = trim($_POST['token'] ?? '');
$eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
$lateReason = isset($_POST['late_reason']) && is_string($_POST['late_reason'])
    ? trim($_POST['late_reason'])
    : '';
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    echo json_encode(['success' => false, 'message' => 'Invalid QR code.']);
    exit;
}
if (!$eventId || !eventRoleAllowed($pdo, $eventId, $_SESSION)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You are not authorized to scan for this event.']);
    exit;
}
if (strlen($lateReason) > 500) {
    echo json_encode(['success' => false, 'message' => 'Late-arrival reasons must be 500 characters or fewer.']);
    exit;
}

$stmt = $pdo->prepare("SELECT ea.id, ea.user_id AS attendee_user_id, ea.attendance_status,
        ea.checked_in_at, ea.checked_out_at, ea.late_reason, r.id AS event_id, r.event_name,
        r.date_of_use, r.time_start, r.time_end,
        u.full_name, u.user_id AS usn, u.section, u.course AS program, u.adviser, u.id_photo
    FROM event_attendees ea
    JOIN reservations r ON r.id = ea.reservation_id
    JOIN users u ON u.id = ea.user_id
    LEFT JOIN user_qr_codes q ON q.user_id = u.id
    WHERE ea.reservation_id = ? AND (ea.qr_token = ? OR q.qr_token = ?)
      AND u.status = 'active' AND u.role = 'student'
      AND r.status = 'approved'");
$stmt->execute([$eventId, $token, $token]);
$attendee = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$attendee) {
    echo json_encode(['success' => false, 'message' => 'This QR code is invalid or the student is not registered for this event.']);
    exit;
}

$now = campusEventNow();
$startsAt = campusEventDateTime($attendee['date_of_use'] . ' ' . $attendee['time_start']);
$endsAt = campusEventDateTime($attendee['date_of_use'] . ' ' . $attendee['time_end']);
$detailsFor = static function (?string $checkedInAt, ?string $checkedOutAt, ?string $reason, string $nextAction) use ($attendee, $startsAt, $endsAt, $now): array {
    $isLate = $checkedInAt !== null
        ? campusEventDateTime($checkedInAt) > $startsAt
        : $now > $startsAt;
    $isEarlyDeparture = $checkedOutAt !== null && campusEventDateTime($checkedOutAt) < $endsAt;

    return [
        'full_name' => $attendee['full_name'],
        'usn' => $attendee['usn'],
        'section' => $attendee['section'],
        'program' => $attendee['program'],
        'adviser' => $attendee['adviser'],
        'id_photo' => $attendee['id_photo'],
        'event_name' => $attendee['event_name'],
        'valid_from' => $startsAt->modify('-30 minutes')->format(DateTimeInterface::ATOM),
        'valid_until' => $endsAt->format(DateTimeInterface::ATOM),
        'event_start' => $startsAt->format(DateTimeInterface::ATOM),
        'event_end' => $endsAt->format(DateTimeInterface::ATOM),
        'next_action' => $nextAction,
        'checked_in_at' => $checkedInAt,
        'checked_out_at' => $checkedOutAt,
        'late_reason' => $reason,
        'is_late' => $isLate,
        'is_early_departure' => $isEarlyDeparture,
    ];
};
$details = $detailsFor(
    $attendee['checked_in_at'] === null ? null : (string) $attendee['checked_in_at'],
    $attendee['checked_out_at'] === null ? null : (string) $attendee['checked_out_at'],
    $attendee['late_reason'] === null ? null : (string) $attendee['late_reason'],
    $attendee['checked_in_at'] === null ? 'check_in' : ($attendee['checked_out_at'] === null ? 'check_out' : 'complete')
);
if ((int) $attendee['attendee_user_id'] === (int) $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'You cannot scan your own attendance QR code.', 'details' => $details]);
    exit;
}

if ($attendee['checked_in_at'] === null) {
    if ($now < $startsAt->modify('-30 minutes') || $now > $endsAt) {
        echo json_encode(['success' => false, 'message' => 'Check-in is only available from 30 minutes before the event until it ends.', 'details' => $details]);
        exit;
    }
    if ($attendee['attendance_status'] !== 'registered') {
        echo json_encode(['success' => false, 'message' => 'This student is marked unable to attend or absent.', 'details' => $details]);
        exit;
    }

    $isLate = $now > $startsAt;
    if ($isLate && $lateReason === '') {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'needs_late_reason' => true,
            'message' => 'This student arrived after the event start. Enter a reason to record the late check-in.',
            'details' => $details,
        ]);
        exit;
    }

    $update = $pdo->prepare("UPDATE event_attendees
        SET attendance_status = 'attended', checked_in_at = ?, late_reason = ?
        WHERE id = ? AND attendance_status = 'registered' AND checked_in_at IS NULL");
    $update->execute([$now->format('Y-m-d H:i:s'), $isLate ? $lateReason : null, $attendee['id']]);
    $message = $isLate
        ? $attendee['full_name'] . ' checked in late.'
        : $attendee['full_name'] . ' checked in on time.';
} elseif ($attendee['checked_out_at'] === null) {
    $update = $pdo->prepare('UPDATE event_attendees SET checked_out_at = ?
        WHERE id = ? AND checked_in_at IS NOT NULL AND checked_out_at IS NULL');
    $update->execute([$now->format('Y-m-d H:i:s'), $attendee['id']]);
    $message = $attendee['full_name'] . ' checked out.';
} else {
    echo json_encode(['success' => false, 'message' => $attendee['full_name'] . ' has already checked out.', 'details' => $details]);
    exit;
}

$success = $update->rowCount() === 1;
if (!$success) {
    echo json_encode(['success' => false, 'message' => 'Attendance changed before this scan could be recorded. Scan the QR again to refresh its status.', 'details' => $details]);
    exit;
}

$refresh = $pdo->prepare('SELECT checked_in_at, checked_out_at, late_reason FROM event_attendees WHERE id = ?');
$refresh->execute([$attendee['id']]);
$record = $refresh->fetch(PDO::FETCH_ASSOC);
$details = $detailsFor(
    (string) $record['checked_in_at'],
    $record['checked_out_at'] === null ? null : (string) $record['checked_out_at'],
    $record['late_reason'] === null ? null : (string) $record['late_reason'],
    $record['checked_out_at'] === null ? 'check_out' : 'complete'
);
echo json_encode([
    'success' => $success,
    'message' => $message,
    'details' => $details,
]);
