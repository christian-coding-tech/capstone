<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$command = strtolower($argv[1] ?? 'status');
if (!in_array($command, ['status', 'baseline', 'apply'], true)) {
    fwrite(STDERR, "Usage: php db/migrate.php [status|baseline|apply]\n");
    exit(2);
}

$_SERVER['HTTP_HOST'] = getenv('HTTP_HOST') ?: 'localhost';
require_once __DIR__ . '/connection.php';

function migrationLedgerExists(PDO $pdo): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $statement->execute(['schema_migrations']);

    return (int) $statement->fetchColumn() > 0;
}

function ensureMigrationLedger(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(191) NOT NULL PRIMARY KEY,
            checksum CHAR(64) NOT NULL,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
    );
}

function currentSchemaGaps(PDO $pdo): array
{
    $requiredSchema = [
        'admin_seen' => ['admin_id', 'tab_name', 'last_seen'],
        'event_attendees' => ['reservation_id', 'user_id', 'qr_token', 'attendance_status', 'invite_read', 'invited_at', 'checked_in_at', 'checked_out_at', 'late_reason'],
        'event_calendar_links' => ['reservation_id', 'calendar_url', 'link_label'],
        'event_scan_authorizations' => ['reservation_id', 'user_id', 'granted_by'],
        'facility_schedule_history' => ['facility_name', 'action', 'reason', 'changed_at'],
        'facility_schedules' => ['facility_name', 'title', 'day_of_week', 'time_start', 'time_end'],
        'feedback' => ['id', 'message', 'created_at'],
        'login_logs' => ['user_id', 'action', 'timestamp'],
        'password_resets' => ['user_id', 'token', 'expires_at', 'used', 'created_at'],
        'proposal_notifications' => ['user_id', 'proposal_id', 'notification_type', 'created_at'],
        'reservations' => ['teacher_id', 'venue_id', 'event_name', 'target_course', 'target_department', 'attendees_seeded', 'date_of_use', 'time_start', 'time_end', 'status', 'proposal_pdf'],
        'student_proposals' => ['student_id', 'reviewer_id', 'venue_id', 'status', 'deadline_at'],
        'user_qr_codes' => ['user_id', 'qr_token'],
        'users' => ['user_id', 'password', 'full_name', 'role', 'email', 'course', 'department', 'section', 'adviser', 'id_photo', 'status'],
        'venues' => ['name'],
    ];
    $tableQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $columnQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $gaps = [];

    foreach ($requiredSchema as $table => $columns) {
        $tableQuery->execute([$table]);
        if ((int) $tableQuery->fetchColumn() === 0) {
            $gaps[] = "missing table {$table}";
            continue;
        }
        foreach ($columns as $column) {
            $columnQuery->execute([$table, $column]);
            if ((int) $columnQuery->fetchColumn() === 0) {
                $gaps[] = "missing column {$table}.{$column}";
            }
        }
    }

    return $gaps;
}

function migrationFiles(): array
{
    $files = glob(__DIR__ . '/migrations/*.sql') ?: [];
    sort($files, SORT_STRING);
    return $files;
}

function migrationVersion(string $file): string
{
    return basename($file, '.sql');
}

function migrationChecksum(string $file): string
{
    $checksum = hash_file('sha256', $file);
    if ($checksum === false) {
        throw new RuntimeException('Unable to checksum migration ' . basename($file) . '.');
    }

    return $checksum;
}

function migrationAlreadyPresent(PDO $pdo, string $version): bool
{
    if ($version === '20261223120000_profile_image') {
        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'profile_image'"
        );
        $statement->execute();

        return (int) $statement->fetchColumn() > 0;
    }

    if ($version === '20261222120000_password_reset_token_index') {
        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'password_resets' AND column_name = 'token'"
        );
        $statement->execute();

        return (int) $statement->fetchColumn() > 0;
    }

    return false;
}

function recordMigration(PDO $pdo, string $version, string $checksum): void
{
    $statement = $pdo->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (?, ?)');
    $statement->execute([$version, $checksum]);
}

function migrationStatus(PDO $pdo): void
{
    if (!migrationLedgerExists($pdo)) {
        echo "Migration ledger not initialized. Verify the current schema, then run: php db/migrate.php baseline\n";
        return;
    }

    $applied = $pdo->query('SELECT version, checksum FROM schema_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
    $baseline = '20261222000000_current_schema_baseline';
    echo isset($applied[$baseline]) ? "Baseline: recorded\n" : "Baseline: not recorded\n";

    foreach (migrationFiles() as $file) {
        $version = migrationVersion($file);
        $checksum = migrationChecksum($file);
        if (isset($applied[$version])) {
            if (!hash_equals((string) $applied[$version], $checksum)) {
                echo "{$version}: checksum changed since it was applied\n";
            } else {
                echo "{$version}: applied\n";
            }
        } elseif (migrationAlreadyPresent($pdo, $version)) {
            echo "{$version}: present in schema but not recorded; apply will record it\n";
        } else {
            echo "{$version}: pending\n";
        }
    }
}

try {
    if ($command === 'status') {
        migrationStatus($pdo);
        exit(0);
    }

    ensureMigrationLedger($pdo);
    $baselineVersion = '20261222000000_current_schema_baseline';
    $baselineChecksum = hash('sha256', 'aclc-current-schema-baseline-v1');

    if ($command === 'baseline') {
        $gaps = currentSchemaGaps($pdo);
        if ($gaps) {
            fwrite(STDERR, "Cannot record baseline; the database is missing required current-schema objects:\n");
            foreach ($gaps as $gap) {
                fwrite(STDERR, " - {$gap}\n");
            }
            exit(1);
        }

        $statement = $pdo->prepare('SELECT checksum FROM schema_migrations WHERE version = ?');
        $statement->execute([$baselineVersion]);
        $existingChecksum = $statement->fetchColumn();
        if ($existingChecksum !== false) {
            if (!hash_equals($baselineChecksum, (string) $existingChecksum)) {
                throw new RuntimeException('The recorded baseline checksum does not match.');
            }
            echo "Current schema baseline is already recorded.\n";
            exit(0);
        }

        recordMigration($pdo, $baselineVersion, $baselineChecksum);
        echo "Current schema baseline recorded.\n";
        exit(0);
    }

    $baseline = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = ?');
    $baseline->execute([$baselineVersion]);
    if (!$baseline->fetchColumn()) {
        throw new RuntimeException('Record the verified current schema baseline before applying migrations.');
    }

    $appliedQuery = $pdo->prepare('SELECT checksum FROM schema_migrations WHERE version = ?');
    $pending = 0;
    foreach (migrationFiles() as $file) {
        $version = migrationVersion($file);
        $checksum = migrationChecksum($file);
        $appliedQuery->execute([$version]);
        $appliedChecksum = $appliedQuery->fetchColumn();
        if ($appliedChecksum !== false) {
            if (!hash_equals($checksum, (string) $appliedChecksum)) {
                throw new RuntimeException("Migration {$version} changed after being applied.");
            }
            continue;
        }

        if (migrationAlreadyPresent($pdo, $version)) {
            recordMigration($pdo, $version, $checksum);
            echo "Recorded existing schema change: {$version}\n";
            continue;
        }

        $sql = file_get_contents($file);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException("Migration {$version} is empty or unreadable.");
        }

        $pdo->exec($sql);
        recordMigration($pdo, $version, $checksum);
        echo "Applied: {$version}\n";
        $pending++;
    }

    if ($pending === 0) {
        echo "Database is up to date.\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Migration command failed: ' . $error->getMessage() . "\n");
    exit(1);
}
