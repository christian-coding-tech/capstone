<?php
require_once '../db/connection.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT);
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
$month = $month && $month >= 1 && $month <= 12 ? $month : (int) date('n');
$year = $year && $year >= 2020 && $year <= 2100 ? $year : (int) date('Y');

try {
    $stmt = $pdo->prepare("SELECT r.id, r.event_name, r.date_of_use, r.time_start, r.time_end,
            r.target_course, r.target_department, v.name AS venue_name,
            l.calendar_url, l.link_label
        FROM reservations r JOIN venues v ON v.id = r.venue_id
        LEFT JOIN event_calendar_links l ON l.reservation_id = r.id
        WHERE r.status = 'approved' AND MONTH(r.date_of_use) = ? AND YEAR(r.date_of_use) = ?
        ORDER BY r.date_of_use, r.time_start");
    $stmt->execute([$month, $year]);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $e) {
    error_log('Public event calendar request failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'The campus event calendar is temporarily unavailable.']);
}
