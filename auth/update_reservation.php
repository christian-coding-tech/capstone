<?php
session_start();
require_once '../db/connection.php';
require_once 'mqtt_helper.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$reservation_id   = trim($_POST['reservation_id']   ?? '');
$action           = trim($_POST['action']           ?? '');
$rejection_reason = trim($_POST['rejection_reason'] ?? '');
$admin_id         = $_SESSION['user_id'];

if (!$reservation_id || !in_array($action, ['approved', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data.']);
    exit;
}

if ($action === 'rejected' && !$rejection_reason) {
    echo json_encode(['success' => false, 'message' => 'Please provide a reason for rejection.']);
    exit;
}

if ($action === 'approved') {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        UPDATE reservations
        SET status = 'approved',
            rejection_reason = NULL,
            is_read = 0,
            approved_by = ?,
            approved_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$admin_id, $reservation_id]);
    require_once 'event_helpers.php';
    seedEventAttendees($pdo, (int) $reservation_id);
    $pdo->commit();
} else {
    $stmt = $pdo->prepare("
        UPDATE reservations
        SET status = 'rejected',
            rejection_reason = ?,
            is_read = 0,
            approved_by = NULL,
            approved_at = NULL
        WHERE id = ?
    ");
    $stmt->execute([$rejection_reason, $reservation_id]);
}

$published = publishCampusUpdate();
echo json_encode([
    'success' => true,
    'message' => 'Reservation ' . $action . ' successfully.',
    'warning' => $published ? null : 'The MQTT update could not be sent; other pages will use periodic refresh.'
]);
exit;
?>