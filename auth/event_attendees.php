<?php
session_start();
require_once '../db/connection.php';
require_once 'event_helpers.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'teacher', 'student'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$eventId = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
if (!$eventId || !eventRoleAllowed($pdo, $eventId, $_SESSION)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You cannot view this event roster.']);
    exit;
}

try {
    seedEventAttendees($pdo, $eventId);
    $stmt = $pdo->prepare("SELECT ea.user_id, ea.attendance_status, ea.checked_in_at, ea.checked_out_at, ea.late_reason,
            r.date_of_use, r.time_start, r.time_end,
            u.full_name, u.user_id AS school_id, u.course, u.department
        FROM event_attendees ea
        JOIN users u ON u.id = ea.user_id
        JOIN reservations r ON r.id = ea.reservation_id
        WHERE ea.reservation_id = ? ORDER BY u.course, u.full_name");
    $stmt->execute([$eventId]);
    $attendees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($attendees as &$attendee) {
        $startsAt = campusEventDateTime($attendee['date_of_use'] . ' ' . $attendee['time_start']);
        $endsAt = campusEventDateTime($attendee['date_of_use'] . ' ' . $attendee['time_end']);
        $attendee['is_late'] = $attendee['checked_in_at'] !== null
            && campusEventDateTime($attendee['checked_in_at']) > $startsAt;
        $attendee['is_early_departure'] = $attendee['checked_out_at'] !== null
            && campusEventDateTime($attendee['checked_out_at']) < $endsAt;
        unset($attendee['date_of_use'], $attendee['time_start'], $attendee['time_end']);
    }
    unset($attendee);
    echo json_encode(['success' => true, 'data' => $attendees]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to load attendance list.']);
}
