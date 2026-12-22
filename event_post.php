<?php
session_start();

$event = null;
$pageStatus = 200;
$message = '';
$accountId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
$accountRole = $_SESSION['role'] ?? '';
$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($accountId < 1 || !in_array($accountRole, ['admin', 'teacher', 'student'], true)) {
    $pageStatus = 403;
    $message = 'Sign in with an active campus account to view event posts.';
} elseif (!$eventId || $eventId < 1) {
    $pageStatus = 404;
    $message = 'This campus event could not be found.';
} else {
    require_once 'db/connection.php';
    require_once __DIR__ . '/auth/event_access_helpers.php';
    try {
        if (activeCampusAccountId($pdo, $_SESSION) === null) {
            $pageStatus = 403;
            $message = 'Sign in with an active campus account to view event posts.';
        } else {
            $stmt = $pdo->prepare("SELECT r.event_name, r.date_of_use, r.time_start, r.time_end,
                    r.target_course, r.target_department, v.name AS venue_name, u.full_name AS host_name,
                    l.calendar_url, l.link_label
                FROM reservations r
                JOIN venues v ON v.id = r.venue_id
                JOIN users u ON u.id = r.teacher_id
                LEFT JOIN event_calendar_links l ON l.reservation_id = r.id
                WHERE r.id = ? AND r.status = 'approved'");
            $stmt->execute([$eventId]);
            $event = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$event) {
                $pageStatus = 404;
                $message = 'This campus event could not be found.';
            }
        }
    } catch (Throwable $e) {
        error_log('Campus event post request failed: ' . $e->getMessage());
        $pageStatus = 500;
        $message = 'The event post is temporarily unavailable.';
    }
}

http_response_code($pageStatus);

function eventPostEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/8e3a2f28fd.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="css/login.css?v=<?= filemtime(__DIR__ . '/css/login.css') ?>">
    <title><?= $event ? eventPostEscape($event['event_name']) . ' — ACLC Fatima Campus' : 'Campus event — ACLC Fatima Campus' ?></title>
</head>
<body>
    <main class="page-shell">
        <header class="page-header">
            <div>
                <p class="login-kicker">ACLC Fatima Campus</p>
                <h1 class="login-title"><?= $event ? 'Campus event' : 'Event post unavailable' ?></h1>
                <p class="login-subtitle"><?= $event ? 'Event details for campus account holders.' : eventPostEscape($message) ?></p>
            </div>
            <a class="admin-link" href="index.php#campusEventsTitle">Back to calendar</a>
        </header>

        <?php if ($event): ?>
            <section class="landing-events" aria-labelledby="eventPostTitle">
                <div class="landing-events-heading">
                    <div>
                        <p class="login-kicker">Account-only event post</p>
                        <h2 id="eventPostTitle"><?= eventPostEscape($event['event_name']) ?></h2>
                    </div>
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                </div>
                <div class="public-calendar-events">
                    <article class="public-event-item">
                        <span class="public-event-time">
                            <?= eventPostEscape(date('F j, Y', strtotime($event['date_of_use']))) ?><br>
                            <?= eventPostEscape(date('g:i A', strtotime($event['time_start']))) ?>–<?= eventPostEscape(date('g:i A', strtotime($event['time_end']))) ?>
                        </span>
                        <div>
                            <strong><?= eventPostEscape($event['venue_name']) ?></strong>
                            <span>Hosted by <?= eventPostEscape($event['host_name']) ?></span>
                            <?php if ($event['target_course'] || $event['target_department']): ?>
                                <span>For <?= eventPostEscape($event['target_course'] ?: $event['target_department']) ?></span>
                            <?php endif; ?>
                            <?php if ($event['calendar_url']): ?>
                                <a class="public-event-link" href="<?= eventPostEscape($event['calendar_url']) ?>" target="_blank" rel="noopener noreferrer">
                                    <?= eventPostEscape($event['link_label'] ?: 'Additional event details') ?>
                                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
            </section>
        <?php else: ?>
            <section class="landing-events" aria-live="polite">
                <div class="landing-events-heading">
                    <div>
                        <p class="login-kicker">Event access</p>
                        <h2><?= eventPostEscape($message) ?></h2>
                    </div>
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
