<?php
session_start();
require_once __DIR__ . '/../db/connection.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$roleCounts = ['admin' => 0, 'teacher' => 0, 'student' => 0];
$statusCounts = ['active' => 0, 'inactive' => 0, 'deactivated' => 0];
$reservationCounts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
$attendanceCounts = ['registered' => 0, 'attended' => 0, 'absent' => 0, 'unavailable' => 0];
$proposalCounts = [
    'pending_review' => 0,
    'submitted_admin' => 0,
    'escalated' => 0,
    'approved' => 0,
    'rejected' => 0,
];

try {
    foreach ($pdo->query('SELECT role, COUNT(*) AS total FROM users GROUP BY role')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['role'], $roleCounts)) {
            $roleCounts[$row['role']] = (int) $row['total'];
        }
    }

    foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM users GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['status'], $statusCounts)) {
            $statusCounts[$row['status']] = (int) $row['total'];
        }
    }

    foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM reservations GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['status'], $reservationCounts)) {
            $reservationCounts[$row['status']] = (int) $row['total'];
        }
    }

    foreach ($pdo->query('SELECT attendance_status, COUNT(*) AS total FROM event_attendees GROUP BY attendance_status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['attendance_status'], $attendanceCounts)) {
            $attendanceCounts[$row['attendance_status']] = (int) $row['total'];
        }
    }

    foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM student_proposals GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['status'], $proposalCounts)) {
            $proposalCounts[$row['status']] = (int) $row['total'];
        }
    }

    $timezone = new DateTimeZone('Asia/Manila');
    $thisMonth = new DateTimeImmutable('first day of this month', $timezone);
    $nextMonth = $thisMonth->modify('+1 month');
    $firstMonth = $thisMonth->modify('-11 months');
    $endMonth = $nextMonth;

    $totals = [
        'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'active_users' => $statusCounts['active'],
        'reservations' => (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn(),
        'attendance_records' => (int) $pdo->query('SELECT COUNT(*) FROM event_attendees')->fetchColumn(),
        'student_proposals' => (int) $pdo->query('SELECT COUNT(*) FROM student_proposals')->fetchColumn(),
        'feedback' => (int) $pdo->query('SELECT COUNT(*) FROM feedback')->fetchColumn(),
        'new_users_this_month' => 0,
        'logins_last_30_days' => 0,
        'upcoming_events' => 0,
    ];

    $newUsersQuery = $pdo->prepare('SELECT COUNT(*) FROM users WHERE created_at >= ? AND created_at < ?');
    $newUsersQuery->execute([
        $thisMonth->format('Y-m-d H:i:s'),
        $nextMonth->format('Y-m-d H:i:s'),
    ]);
    $totals['new_users_this_month'] = (int) $newUsersQuery->fetchColumn();

    $totals['logins_last_30_days'] = (int) $pdo->query("
        SELECT COUNT(*) FROM login_logs
        WHERE action = 'login' AND timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ")->fetchColumn();

    $upcomingEventsQuery = $pdo->prepare("
        SELECT COUNT(*) FROM reservations
        WHERE status = 'approved' AND TIMESTAMP(date_of_use, time_end) >= ?
    ");
    $upcomingEventsQuery->execute([(new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:s')]);
    $totals['upcoming_events'] = (int) $upcomingEventsQuery->fetchColumn();

    $monthlyCounts = [];
    $monthlyUsersQuery = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
        FROM users
        WHERE created_at >= ? AND created_at < ?
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ");
    $monthlyUsersQuery->execute([
        $firstMonth->format('Y-m-d H:i:s'),
        $endMonth->format('Y-m-d H:i:s'),
    ]);
    foreach ($monthlyUsersQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $monthlyCounts[$row['month']] = (int) $row['total'];
    }

    $registrationsByMonth = [];
    $reservationsByMonthCounts = [];
    $monthlyReservationsQuery = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
        FROM reservations
        WHERE created_at >= ? AND created_at < ?
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ");
    $monthlyReservationsQuery->execute([
        $firstMonth->format('Y-m-d H:i:s'),
        $endMonth->format('Y-m-d H:i:s'),
    ]);
    foreach ($monthlyReservationsQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $reservationsByMonthCounts[$row['month']] = (int) $row['total'];
    }

    $reservationsByMonth = [];
    for ($index = 0; $index < 12; $index++) {
        $month = $firstMonth->modify("+$index months");
        $key = $month->format('Y-m');
        $registrationsByMonth[] = [
            'month' => $key,
            'label' => $month->format('M'),
            'count' => $monthlyCounts[$key] ?? 0,
        ];
        $reservationsByMonth[] = [
            'month' => $key,
            'label' => $month->format('M'),
            'count' => $reservationsByMonthCounts[$key] ?? 0,
        ];
    }
} catch (PDOException $error) {
    error_log('Admin dashboard statistics query failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to load dashboard statistics.']);
    exit;
}

echo json_encode([
    'success' => true,
    'totals' => $totals,
    'users_by_role' => $roleCounts,
    'users_by_status' => $statusCounts,
    'reservations_by_status' => $reservationCounts,
    'attendance_by_status' => $attendanceCounts,
    'proposals_by_status' => $proposalCounts,
    'registrations_by_month' => $registrationsByMonth,
    'reservations_by_month' => $reservationsByMonth,
]);
exit;
