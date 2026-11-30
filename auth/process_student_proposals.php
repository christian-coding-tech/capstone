<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/student_proposal_helpers.php';

$lock = (int) $pdo->query("SELECT GET_LOCK('student_proposal_deadline_processor', 0)")->fetchColumn();
if ($lock !== 1) {
    fwrite(STDERR, "Another proposal deadline task is already running.\n");
    exit(1);
}

try {
    $result = processStudentProposalDeadlines($pdo);
    printf("Processed proposals: %d escalated, %d reminders queued.\n", $result['escalated'], $result['reminded']);
} catch (Throwable $error) {
    error_log('Student proposal deadline task failed: ' . $error->getMessage());
    fwrite(STDERR, "Proposal deadline processing failed.\n");
    exit(1);
} finally {
    $pdo->query("SELECT RELEASE_LOCK('student_proposal_deadline_processor')");
}
