<?php
session_start();
require_once '../db/connection.php';
require_once 'event_helpers.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['student', 'teacher', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Sign in to view account notifications.']);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $markRead = $pdo->prepare('UPDATE event_attendees SET invite_read = 1 WHERE user_id = ? AND invite_read = 0');
        $markRead->execute([$_SESSION['user_id']]);
        $proposalRead = $pdo->prepare('UPDATE proposal_notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL');
        $proposalRead->execute([$_SESSION['user_id']]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }

    if ($_SESSION['role'] === 'student') {
        seedEventAttendees($pdo);
    }
    $stmt = $pdo->prepare("SELECT ea.reservation_id AS event_id, ea.invite_read, ea.invited_at,
            r.event_name, r.date_of_use, r.time_start, r.time_end,
            v.name AS venue_name, host.full_name AS host_name
        FROM event_attendees ea
        JOIN reservations r ON r.id = ea.reservation_id
        JOIN venues v ON v.id = r.venue_id
        JOIN users host ON host.id = r.teacher_id
        WHERE ea.user_id = ? AND r.status = 'approved'
          AND TIMESTAMP(r.date_of_use, r.time_end) >= NOW()
        ORDER BY ea.invited_at DESC, r.date_of_use, r.time_start
        LIMIT 30");
    $stmt->execute([$_SESSION['user_id']]);
    $eventInvitations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $notifications = [];
    foreach ($eventInvitations as $notification) {
        $notifications[] = [
            'kind' => 'event',
            'title' => $notification['event_name'],
            'detail' => $notification['venue_name'] . ' · ' . $notification['date_of_use'] . ' · Hosted by ' . $notification['host_name'],
            'created_at' => $notification['invited_at'],
            'is_read' => (int) $notification['invite_read'],
            'href' => 'student.php#eventHistory'
        ];
    }
    $proposalStmt = $pdo->prepare('SELECT message, created_at, read_at FROM proposal_notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
    $proposalStmt->execute([$_SESSION['user_id']]);
    $proposalItems = $proposalStmt->fetchAll(PDO::FETCH_ASSOC);
    $href = $_SESSION['role'] === 'student' ? 'student.php#studentProposals'
        : ($_SESSION['role'] === 'teacher' ? 'teacher.php#student-proposals' : 'admin.php#student-proposals');
    foreach ($proposalItems as $item) {
        $notifications[] = [
            'kind' => 'proposal',
            'title' => 'Room reservation proposal',
            'detail' => $item['message'],
            'created_at' => $item['created_at'],
            'is_read' => $item['read_at'] !== null,
            'href' => $href
        ];
    }
    usort($notifications, static fn(array $left, array $right): int => strcmp($right['created_at'], $left['created_at']));
    $notifications = array_slice($notifications, 0, 30);
    $unread = count(array_filter($notifications, static fn(array $item): bool => !$item['is_read']));
    echo json_encode(['success' => true, 'unread' => $unread, 'data' => $notifications]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Account notification load failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Notifications are temporarily unavailable. Apply the required event and student proposal migrations.']);
}
