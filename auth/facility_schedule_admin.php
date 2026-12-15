<?php
session_start();
require_once '../db/connection.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function respond($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    respond(['success' => false, 'message' => 'Unauthorized.'], 403);
}

function cleanTime($value, $fieldName)
{
    if (!is_string($value)) {
        throw new InvalidArgumentException('Enter a valid ' . $fieldName . ' time.');
    }
    $value = trim($value);
    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
        $value .= ':00';
    }
    $parsed = DateTime::createFromFormat('!H:i:s', $value);
    if (!$parsed || $parsed->format('H:i:s') !== $value) {
        throw new InvalidArgumentException('Enter a valid ' . $fieldName . ' time.');
    }
    return $value;
}

function validateSchedule($source)
{
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    foreach (['facility_name', 'title', 'day_of_week', 'details'] as $field) {
        if (isset($source[$field]) && !is_string($source[$field])) {
            throw new InvalidArgumentException('Schedule fields must contain text values.');
        }
    }
    $facility = trim($source['facility_name'] ?? '');
    $title = trim($source['title'] ?? '');
    $day = trim($source['day_of_week'] ?? '');
    $start = cleanTime($source['time_start'] ?? '', 'start');
    $end = cleanTime($source['time_end'] ?? '', 'end');
    $details = trim($source['details'] ?? '');

    if ($facility === '' || strlen($facility) > 150) {
        throw new InvalidArgumentException('Enter a facility name (up to 150 characters).');
    }
    if ($title === '' || strlen($title) > 150) {
        throw new InvalidArgumentException('Enter a schedule title (up to 150 characters).');
    }
    if (!in_array($day, $days, true)) {
        throw new InvalidArgumentException('Choose a valid day of the week.');
    }
    if ($start >= $end) {
        throw new InvalidArgumentException('The end time must be later than the start time.');
    }
    if (strlen($details) > 2000) {
        throw new InvalidArgumentException('Schedule details must be 2000 characters or fewer.');
    }

    return [
        'facility_name' => $facility,
        'title' => $title,
        'day_of_week' => $day,
        'time_start' => $start,
        'time_end' => $end,
        'details' => $details === '' ? null : $details
    ];
}

function validateScheduleId($value)
{
    if (!is_string($value) && !is_int($value)) {
        throw new InvalidArgumentException('Choose a valid schedule.');
    }
    if ($value === '') {
        return 0;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id < 0) {
        throw new InvalidArgumentException('Choose a valid schedule.');
    }
    return $id;
}

function saveHistory($pdo, $scheduleId, $facility, $action, $oldValues, $newValues, $reason, $adminId)
{
    $stmt = $pdo->prepare("INSERT INTO facility_schedule_history
        (schedule_id, facility_name, action, old_values, new_values, reason, changed_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $scheduleId,
        $facility,
        $action,
        $oldValues === null ? null : json_encode($oldValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $newValues === null ? null : json_encode($newValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $reason,
        $adminId
    ]);
}

function parseScheduleCsv($file)
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Choose a CSV file to import.');
    }
    if ((int) $file['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('The schedule CSV must be 2 MB or smaller.');
    }
    if (strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION)) !== 'csv') {
        throw new InvalidArgumentException('Upload a .csv schedule file.');
    }

    $handle = fopen($file['tmp_name'], 'rb');
    if (!$handle) {
        throw new InvalidArgumentException('The uploaded schedule file could not be read.');
    }
    $header = fgetcsv($handle, 0, ',', '"', '\\');
    if (!$header) {
        fclose($handle);
        throw new InvalidArgumentException('The CSV file is empty.');
    }

    $aliases = [
        'facility_name' => 'facility',
        'venue' => 'facility',
        'room' => 'facility',
        'activity' => 'title',
        'schedule' => 'title',
        'day_of_week' => 'day',
        'start' => 'start_time',
        'time_start' => 'start_time',
        'end' => 'end_time',
        'time_end' => 'end_time',
        'notes' => 'details'
    ];
    $headers = [];
    foreach ($header as $index => $value) {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', (string) $value);
        $key = strtolower(trim($value));
        $key = trim(preg_replace('/[^a-z0-9]+/', '_', $key), '_');
        $headers[$index] = $aliases[$key] ?? $key;
    }
    foreach (['facility', 'title', 'day', 'start_time', 'end_time'] as $required) {
        if (!in_array($required, $headers, true)) {
            fclose($handle);
            throw new InvalidArgumentException('CSV needs columns: facility, title, day, start_time, end_time; details is optional.');
        }
    }

    $records = [];
    $line = 1;
    while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
        $line++;
        if (count($row) === 1 && trim((string) $row[0]) === '') {
            continue;
        }
        if (count($row) !== count($headers)) {
            fclose($handle);
            throw new InvalidArgumentException('CSV row ' . $line . ' has a different number of values than the header.');
        }
        $source = [];
        foreach ($headers as $index => $key) {
            $source[$key] = $row[$index] ?? '';
        }
        try {
            $records[] = validateSchedule([
                'facility_name' => $source['facility'] ?? '',
                'title' => $source['title'] ?? '',
                'day_of_week' => $source['day'] ?? '',
                'time_start' => $source['start_time'] ?? '',
                'time_end' => $source['end_time'] ?? '',
                'details' => $source['details'] ?? ''
            ]);
        } catch (InvalidArgumentException $e) {
            fclose($handle);
            throw new InvalidArgumentException('CSV row ' . $line . ': ' . $e->getMessage());
        }
        if (count($records) > 500) {
            fclose($handle);
            throw new InvalidArgumentException('A single upload can contain at most 500 schedule rows.');
        }
    }
    fclose($handle);

    if (!$records) {
        throw new InvalidArgumentException('The CSV contains no schedule rows.');
    }
    return $records;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $schedules = $pdo->query("SELECT id, facility_name, title, day_of_week, time_start, time_end, details, updated_at
            FROM facility_schedules
            ORDER BY facility_name, FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), time_start, title")->fetchAll(PDO::FETCH_ASSOC);
        $history = $pdo->query("SELECT h.id, h.schedule_id, h.facility_name, h.action, h.old_values, h.new_values,
                h.reason, h.changed_at, u.full_name AS admin_name
            FROM facility_schedule_history h
            LEFT JOIN users u ON u.id = h.changed_by
            ORDER BY h.changed_at DESC, h.id DESC
            LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);
        $events = $pdo->query("SELECT r.id, r.event_name, r.date_of_use, r.time_start, r.time_end,
                v.name AS venue_name, l.calendar_url, l.link_label
            FROM reservations r
            JOIN venues v ON v.id = r.venue_id
            LEFT JOIN event_calendar_links l ON l.reservation_id = r.id
            WHERE r.status = 'approved' AND r.date_of_use >= CURRENT_DATE
            ORDER BY r.date_of_use, r.time_start
            LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
        $facilities = $pdo->query("SELECT name AS facility_name FROM venues
            UNION
            SELECT DISTINCT facility_name FROM facility_schedules
            ORDER BY facility_name")->fetchAll(PDO::FETCH_COLUMN);
        respond(['success' => true, 'schedules' => $schedules, 'history' => $history, 'events' => $events, 'facilities' => $facilities]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['success' => false, 'message' => 'Invalid request method.'], 405);
    }

    if (!isset($_POST['action']) || !is_string($_POST['action'])) {
        throw new InvalidArgumentException('Choose a valid action.');
    }
    $action = trim($_POST['action']);
    $adminId = (int) $_SESSION['user_id'];

    if ($action === 'save' || $action === 'delete' || $action === 'import') {
        if (isset($_POST['reason']) && !is_string($_POST['reason'])) {
            throw new InvalidArgumentException('Enter a valid reason for this change.');
        }
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '' || strlen($reason) > 1000) {
            throw new InvalidArgumentException('A reason is required for every schedule change (up to 1000 characters).');
        }
    }

    if ($action === 'save') {
        $values = validateSchedule($_POST);
        $id = validateScheduleId($_POST['id'] ?? '');
        $pdo->beginTransaction();
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT id, facility_name, title, day_of_week, time_start, time_end, details FROM facility_schedules WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $oldValues = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$oldValues) {
                throw new InvalidArgumentException('The schedule no longer exists. Refresh and try again.');
            }
            $stmt = $pdo->prepare('UPDATE facility_schedules SET facility_name = ?, title = ?, day_of_week = ?, time_start = ?, time_end = ?, details = ? WHERE id = ?');
            $stmt->execute([$values['facility_name'], $values['title'], $values['day_of_week'], $values['time_start'], $values['time_end'], $values['details'], $id]);
            saveHistory($pdo, $id, $values['facility_name'], 'updated', $oldValues, $values, $reason, $adminId);
            $message = 'Facility schedule updated.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO facility_schedules (facility_name, title, day_of_week, time_start, time_end, details, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$values['facility_name'], $values['title'], $values['day_of_week'], $values['time_start'], $values['time_end'], $values['details'], $adminId]);
            $id = (int) $pdo->lastInsertId();
            saveHistory($pdo, $id, $values['facility_name'], 'created', null, $values, $reason, $adminId);
            $message = 'Facility schedule added.';
        }
        $pdo->commit();
        respond(['success' => true, 'message' => $message]);
    }

    if ($action === 'delete') {
        $id = validateScheduleId($_POST['id'] ?? '');
        if ($id < 1) {
            throw new InvalidArgumentException('Choose a valid schedule to delete.');
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, facility_name, title, day_of_week, time_start, time_end, details FROM facility_schedules WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $oldValues = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$oldValues) {
            throw new InvalidArgumentException('The schedule no longer exists. Refresh and try again.');
        }
        $stmt = $pdo->prepare('DELETE FROM facility_schedules WHERE id = ?');
        $stmt->execute([$id]);
        saveHistory($pdo, $id, $oldValues['facility_name'], 'deleted', $oldValues, null, $reason, $adminId);
        $pdo->commit();
        respond(['success' => true, 'message' => 'Facility schedule deleted.']);
    }

    if ($action === 'import') {
        $records = parseScheduleCsv($_FILES['schedule_file'] ?? []);
        $pdo->beginTransaction();
        $insert = $pdo->prepare('INSERT INTO facility_schedules (facility_name, title, day_of_week, time_start, time_end, details, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($records as $record) {
            $insert->execute([$record['facility_name'], $record['title'], $record['day_of_week'], $record['time_start'], $record['time_end'], $record['details'], $adminId]);
            saveHistory($pdo, (int) $pdo->lastInsertId(), $record['facility_name'], 'imported', null, $record, $reason, $adminId);
        }
        $pdo->commit();
        respond(['success' => true, 'message' => count($records) . ' schedule rows imported and grouped by facility.']);
    }

    if ($action === 'calendar_link') {
        if (
            !isset($_POST['event_id'], $_POST['calendar_url'], $_POST['link_label'])
            || !is_string($_POST['event_id'])
            || !is_string($_POST['calendar_url'])
            || !is_string($_POST['link_label'])
        ) {
            throw new InvalidArgumentException('Enter valid event link details.');
        }
        $eventId = filter_var($_POST['event_id'], FILTER_VALIDATE_INT);
        $url = trim($_POST['calendar_url']);
        $label = trim($_POST['link_label']);
        if ($eventId === false || $eventId < 1) {
            throw new InvalidArgumentException('Choose a valid approved event.');
        }
        if (strlen($label) > 120) {
            throw new InvalidArgumentException('The link label must be 120 characters or fewer.');
        }
        $stmt = $pdo->prepare("SELECT id FROM reservations WHERE id = ? AND status = 'approved'");
        $stmt->execute([$eventId]);
        if (!$stmt->fetchColumn()) {
            respond(['success' => false, 'message' => 'That approved event could not be found.'], 404);
        }
        if ($url === '') {
            $stmt = $pdo->prepare('DELETE FROM event_calendar_links WHERE reservation_id = ?');
            $stmt->execute([$eventId]);
            respond(['success' => true, 'message' => 'Event calendar link removed.']);
        }
        if (strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Enter a valid event URL.');
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Event links must use http or https.');
        }
        $stmt = $pdo->prepare("INSERT INTO event_calendar_links (reservation_id, calendar_url, link_label, updated_by)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE calendar_url = VALUES(calendar_url), link_label = VALUES(link_label), updated_by = VALUES(updated_by)");
        $stmt->execute([$eventId, $url, $label === '' ? null : $label, $adminId]);
        respond(['success' => true, 'message' => 'Event calendar link saved.']);
    }

    respond(['success' => false, 'message' => 'Unknown action.'], 400);
} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    respond(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Facility schedule request failed: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Facility schedule operation failed. Confirm the facility schedule migration is installed, then try again.'], 500);
}
