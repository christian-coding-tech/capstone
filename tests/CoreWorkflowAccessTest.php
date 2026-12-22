<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../auth/event_access_helpers.php';
require_once __DIR__ . '/../auth/event_helpers.php';
require_once __DIR__ . '/../auth/reservation_helpers.php';

final class CoreWorkflowAccessTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                role TEXT NOT NULL,
                status TEXT NOT NULL
            )"
        );
        $this->pdo->exec(
            "CREATE TABLE reservations (
                id INTEGER PRIMARY KEY,
                teacher_id INTEGER NOT NULL,
                venue_id INTEGER NOT NULL,
                date_of_use TEXT NOT NULL,
                time_start TEXT NOT NULL,
                time_end TEXT NOT NULL,
                status TEXT NOT NULL
            )"
        );
        $this->pdo->exec(
            'CREATE TABLE event_scan_authorizations (
                reservation_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL
            )'
        );
        $this->pdo->exec(
            "INSERT INTO users (id, role, status) VALUES
             (1, 'admin', 'active'),
             (2, 'teacher', 'active'),
             (3, 'student', 'active'),
             (4, 'teacher', 'inactive'),
             (5, 'student', 'active')"
        );
        $this->pdo->exec(
            "INSERT INTO reservations (id, teacher_id, venue_id, date_of_use, time_start, time_end, status)
             VALUES
             (10, 2, 5, '2026-12-22', '10:00:00', '11:00:00', 'approved'),
             (11, 2, 5, '2026-12-22', '13:00:00', '14:00:00', 'pending'),
             (12, 2, 6, '2026-12-22', '10:00:00', '11:00:00', 'approved')"
        );
    }

    public function testReservationConflictsRequireApprovedSameVenueOverlappingTimes(): void
    {
        self::assertTrue(hasApprovedReservationConflict($this->pdo, 5, '2026-12-22', '10:30:00', '11:30:00'));
        self::assertTrue(hasApprovedReservationConflict($this->pdo, 5, '2026-12-22', '09:30:00', '10:30:00'));
        self::assertFalse(hasApprovedReservationConflict($this->pdo, 5, '2026-12-22', '11:00:00', '12:00:00'));
        self::assertFalse(hasApprovedReservationConflict($this->pdo, 5, '2026-12-22', '13:00:00', '14:00:00'));
        self::assertFalse(hasApprovedReservationConflict($this->pdo, 7, '2026-12-22', '10:30:00', '11:30:00'));
        self::assertFalse(hasApprovedReservationConflict($this->pdo, 5, '2026-12-23', '10:30:00', '11:30:00'));
    }

    public function testOnlyActiveHostsAuthorizedScannersAndAdminsCanAccessAttendance(): void
    {
        self::assertTrue(eventRoleAllowed($this->pdo, 10, ['user_id' => 2, 'role' => 'teacher']));
        self::assertTrue(eventRoleAllowed($this->pdo, 10, ['user_id' => 1, 'role' => 'admin']));
        self::assertFalse(eventRoleAllowed($this->pdo, 10, ['user_id' => 5, 'role' => 'student']));

        $this->pdo->exec('INSERT INTO event_scan_authorizations (reservation_id, user_id) VALUES (10, 3)');
        self::assertTrue(eventRoleAllowed($this->pdo, 10, ['user_id' => 3, 'role' => 'student']));
        self::assertFalse(eventRoleAllowed($this->pdo, 10, ['user_id' => 4, 'role' => 'teacher']));
        self::assertFalse(eventRoleAllowed($this->pdo, 10, ['user_id' => 3, 'role' => 'admin']));

        self::assertTrue(eventHostIsTeacher($this->pdo, 10, 2));
        self::assertFalse(eventHostIsTeacher($this->pdo, 10, 4));
    }

    public function testOnlyActiveMatchingSessionsReceiveAccountEventPostLinks(): void
    {
        self::assertNull(activeCampusAccountId($this->pdo, []));
        self::assertNull(activeCampusAccountId($this->pdo, ['user_id' => 3, 'role' => 'admin']));
        self::assertNull(activeCampusAccountId($this->pdo, ['user_id' => 4, 'role' => 'teacher']));
        self::assertSame(3, activeCampusAccountId($this->pdo, ['user_id' => 3, 'role' => 'student']));

        self::assertNull(campusEventPostUrl(null, 10));
        self::assertNull(campusEventPostUrl(3, 0));
        self::assertSame('event_post.php?id=10', campusEventPostUrl(3, 10));
    }
}
