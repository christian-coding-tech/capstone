<?php
require_once '../db/connection.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$facilityInput = $_GET['facility'] ?? '';
if (!is_string($facilityInput)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Choose a valid facility.']);
    exit;
}
$facility = trim($facilityInput);
if ($facility === '' || strlen($facility) > 150) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Choose a valid facility.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT title, day_of_week, time_start, time_end, details
        FROM facility_schedules
        WHERE facility_name = ?
        ORDER BY FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), time_start, title");
    $stmt->execute([$facility]);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $e) {
    error_log('Facility schedule lookup failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Facility schedules are unavailable. Please contact an administrator.']);
}
