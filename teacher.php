<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}
$teacher_name = $_SESSION['user_name'];
if (empty($_SESSION['profile_image_csrf'])) {
    $_SESSION['profile_image_csrf'] = bin2hex(random_bytes(32));
}
$profile_image = is_string($_SESSION['profile_image'] ?? null) ? $_SESSION['profile_image'] : null;
$profile_image_csrf = $_SESSION['profile_image_csrf'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/8e3a2f28fd.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="css/teacher.css">
    <link rel="stylesheet" href="css/dashboard-polish.css?v=<?= filemtime(__DIR__ . '/css/dashboard-polish.css') ?>">
    <link rel="stylesheet" href="css/system-ui.css?v=<?= filemtime(__DIR__ . '/css/system-ui.css') ?>">
    <link rel="stylesheet" href="css/campus-explorer.css?v=<?= filemtime(__DIR__ . '/css/campus-explorer.css') ?>">
    <link rel="stylesheet" href="css/action-loading.css">
    <title>Teacher Dashboard — ACLC Fatima</title>
</head>
<body class="teacher-dashboard">

    <!-- Header -->
    <header class="dashboard-header">
        <div class="header-left">
            <img class="school-logo" src="img/logo.jpg" alt="">
            <div class="header-titles">
                <span class="school-name">ACLC College Tacloban - Fatima Campus</span>
                <span class="page-label">Teacher &amp; Staff Dashboard</span>
            </div>
        </div>
        <div class="header-right">
            <div class="teacher-info">
                <button class="profile-avatar-trigger" id="profileImageOpen" type="button" aria-label="Change profile image" aria-haspopup="dialog" aria-controls="profileImageModal">
                    <?php if ($profile_image): ?>
                        <img class="profile-avatar-image" src="<?php echo htmlspecialchars($profile_image, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                    <?php else: ?>
                        <i class="fa-solid fa-circle-user profile-avatar-fallback" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span class="profile-avatar-edit" aria-hidden="true"><i class="fa-solid fa-camera"></i></span>
                </button>
                <span><?php echo htmlspecialchars($teacher_name); ?></span>
            </div>
            <div class="account-notifications" id="accountNotifications"></div>
            <a href="auth/logout.php" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </header>

    <!-- Main -->
    <main class="dashboard-main">

        <section class="dashboard-hero" aria-labelledby="dashboardWelcome">
            <div class="dashboard-hero-copy">
                <span class="dashboard-eyebrow"><i class="fa-solid fa-sparkles"></i> Faculty &amp; staff workspace</span>
                <h1 id="dashboardWelcome">Welcome back, <?php echo htmlspecialchars($teacher_name); ?></h1>
                <p>Track reservation requests, review approved bookings, and plan your next campus activity.</p>
            </div>
            <div class="dashboard-hero-actions">
                <button class="dashboard-shortcut primary" type="button" onclick="document.getElementById('fabBtn').click()"><i class="fa-solid fa-plus"></i> New reservation</button>
                <a class="dashboard-shortcut" href="index.php#campusEventsTitle"><i class="fa-solid fa-calendar-days"></i> Events calendar</a>
                <button class="dashboard-shortcut" type="button" id="teacherScanQr"><i class="fa-solid fa-camera"></i> Scan student QR</button>
            </div>
        </section>
        <div id="teacherScanRoster" class="hosted-event-roster" hidden></div>

        <!-- Tabs -->
        <div class="dashboard-workspace">
            <aside class="dashboard-sidebar" aria-label="Dashboard sections">
                <div class="dashboard-sidebar-header">
                    <span class="dashboard-sidebar-heading-label">Dashboard menu</span>
                    <button class="dashboard-sidebar-toggle" type="button" aria-controls="teacherDashboardNav" aria-expanded="true" aria-label="Minimize dashboard menu" title="Minimize dashboard menu">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="tabs-wrapper" id="teacherDashboardNav">
                    <div class="tabs">
                        <button class="tab-btn active" data-tab="pending">
                            <i class="fa-solid fa-clock"></i>
                            <span class="dashboard-sidebar-item-label">Pending</span>
                            <span class="badge" id="badge-pending"></span>
                        </button>
                        <button class="tab-btn" data-tab="approved">
                            <i class="fa-solid fa-circle-check"></i>
                            <span class="dashboard-sidebar-item-label">Approved</span>
                            <span class="badge badge-green" id="badge-approved"></span>
                        </button>
                        <button class="tab-btn" data-tab="rejected">
                            <i class="fa-solid fa-circle-xmark"></i>
                            <span class="dashboard-sidebar-item-label">Rejected</span>
                            <span class="badge badge-red" id="badge-rejected"></span>
                        </button>
                        <button class="tab-btn" data-tab="hosted-events">
                            <i class="fa-solid fa-clock-rotate-left"></i><span class="dashboard-sidebar-item-label">Event History</span>
                        </button>
                        <button class="tab-btn" data-tab="student-proposals" id="studentProposalTab">
                            <i class="fa-solid fa-file-signature"></i><span class="dashboard-sidebar-item-label">Student Proposals</span>
                            <span class="badge" id="badge-student-proposals"></span>
                        </button>
                    </div>
                </div>
                <div class="dashboard-sidebar-actions">
                    <button class="dashboard-sidebar-link" id="dashboardCampusOpen" type="button" aria-controls="dashboardCampusModal" aria-haspopup="dialog" aria-expanded="false">
                        <i class="fa-solid fa-cube" aria-hidden="true"></i><span class="dashboard-sidebar-item-label">3D navigation</span>
                    </button>
                </div>
            </aside>
            <section class="dashboard-workspace-content" aria-label="Selected dashboard section">
                <div class="date-filter">
                    <label for="dateFrom">From</label>
                    <input type="date" id="dateFrom">
                    <label for="dateTo">To</label>
                    <input type="date" id="dateTo">
                    <button class="filter-btn" id="applyFilter">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>
                    <button class="filter-btn clear-btn" id="clearFilter">
                        <i class="fa-solid fa-xmark"></i> Clear
                    </button>
                </div>
                <div class="tab-content" id="tabContent">
                    <div class="loading-state">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <span>Loading...</span>
                    </div>
                </div>
            </section>
        </div>

    </main>

    <?php require __DIR__ . '/partials/profile-image-modal.php'; ?>

    <dialog class="proposal-confirm-dialog" id="proposalForwardDialog" aria-labelledby="proposalForwardTitle" aria-describedby="proposalForwardDescription">
        <div class="proposal-confirm-icon" aria-hidden="true"><i class="fa-solid fa-paper-plane"></i></div>
        <p class="proposal-confirm-eyebrow">Forward for final review</p>
        <h2 id="proposalForwardTitle">Send proposal to admin?</h2>
        <p id="proposalForwardDescription">Send this proposal to the administrator for final review?</p>
        <form method="dialog" class="proposal-confirm-actions">
            <button type="submit" class="action-btn proposal-confirm-cancel" value="cancel">Cancel</button>
            <button type="submit" class="action-btn approve-btn" value="forward">
                <i class="fa-solid fa-share" aria-hidden="true"></i> Send to admin
            </button>
        </form>
    </dialog>

    <!-- Floating + Button -->
    <button class="fab-btn" id="fabBtn" title="New Reservation">
        <i class="fa-solid fa-plus"></i>
    </button>

    <!-- Reservation Form Modal -->
    <div class="modal-overlay" id="reservationModal">
        <div class="modal-box">
            <button class="modal-close" id="reservationClose">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <h2 class="modal-title">New Reservation Request</h2>
            <p class="modal-subtitle">Fill in the details below to submit your request</p>
            <div class="modal-error" id="reservationError"></div>
            <div class="modal-success" id="reservationSuccess"></div>
            <form id="reservationForm" class="modal-form" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Proposal PDF <span class="optional">(optional, max 5MB)</span></label>
                    <div class="file-upload-wrap" id="fileUploadWrap">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span id="fileLabel">Click to upload or drag & drop</span>
                        <input type="file" id="proposalPdf" name="proposal_pdf" accept=".pdf">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="dateOfUse">Date of Usage</label>
                        <input type="date" id="dateOfUse" name="date_of_use" required>
                    </div>
                <div class="form-group">
                    <label for="venueSelect">Venue</label>
                    <select id="venueSelect" name="venue_id" required>
                        <option value="">Select a venue</option>
                    </select>
                </div>
                <div class="form-group" id="roomFieldWrap" style="display:none;">
                    <label for="roomNumber">Room Number / Name</label>
                    <input type="text" id="roomNumber" name="room_number" placeholder="e.g. Room 101, Room 203...">
                </div>
                </div>
                <div class="form-group">
                    <label for="eventName">Event</label>
                    <input type="text" id="eventName" name="event_name" placeholder="e.g. Leadership Seminar, Club Meeting..." required>
                </div>
                <div class="form-group">
                    <label for="audienceScope">Invite students by</label>
                    <select id="audienceScope" name="audience_scope">
                        <option value="all">All students</option>
                        <option value="course">Course / program</option>
                        <option value="department">Department</option>
                    </select>
                </div>
                <div class="form-group" id="targetCourseWrap" hidden>
                    <label for="targetCourse">Course / program</label>
                    <select id="targetCourse" name="target_course" disabled><option value="">Select a course</option></select>
                </div>
                <div class="form-group" id="targetDepartmentWrap" hidden>
                    <label for="targetDepartment">Department</label>
                    <select id="targetDepartment" name="target_department" disabled><option value="">Select a department</option></select>
                </div>
                <small class="form-hint">Only active students in the selected audience are invited. QR codes are created after approval.</small>
                <div class="form-row">
                    <div class="form-group">
                        <label for="timeStart">Time Start</label>
                        <input type="time" id="timeStart" name="time_start" required>
                    </div>
                    <div class="form-group">
                        <label for="timeEnd">Time End</label>
                        <input type="time" id="timeEnd" name="time_end" required>
                    </div>
                </div>
                <button type="submit" class="submit-btn" id="reservationSubmit">
                    <span>Submit Request</span>
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Print Modal -->
    <div class="modal-overlay" id="printModal">
        <div class="modal-box modal-box-wide">
            <button class="modal-close" id="printClose">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div id="printContent">
                <!-- filled by JS -->
            </div>
            <div class="print-actions">
                <button class="submit-btn" onclick="window.print()">
                    <i class="fa-solid fa-print"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>
    </div>

    <!-- AI Chatbot -->
    <button class="chatbot-fab chatbot-fab-labeled" id="chatbotToggle" type="button" title="Click here to open chat for assistance" aria-label="Click here to open chat for assistance" aria-controls="chatbotPanel" aria-expanded="false">
        <i class="fa-solid fa-robot" aria-hidden="true"></i>
        <span class="chatbot-fab-label">Click here to open chat for assistance</span>
    </button>

    <div class="chatbot-panel" id="chatbotPanel" role="region" aria-label="Campus Assistant chat" aria-hidden="true">
        <div class="chatbot-header">
            <div class="chatbot-title">
                <i class="fa-solid fa-robot"></i>
                <span>Campus Assistant</span>
            </div>
            <button class="chatbot-close" id="chatbotClose" type="button" aria-label="Minimize Campus Assistant">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="chatbot-messages" id="chatbotMessages">
            <div class="chat-msg bot">
                <div class="chat-bubble">
                    Hi! I'm your Campus Assistant. I can help you with navigation, reservations, and schedules. How can I help you today?
                </div>
            </div>
        </div>
        <div class="chatbot-input-wrap">
            <input type="text" id="chatbotInput" placeholder="Ask me anything...">
            <button class="chatbot-send" id="chatbotSend">
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </div>
    </div>

    <script src="js/campus-time.js?v=<?= filemtime(__DIR__ . '/js/campus-time.js') ?>"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
    <script src="js/event-tools.js?v=<?= filemtime(__DIR__ . '/js/event-tools.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/mqtt@5.10.3/dist/mqtt.min.js"></script>
    <script src="js/mqtt-realtime.js"></script>
    <script src="js/account-notifications.js"></script>
    <div class="action-loader" id="actionLoader" role="status" aria-live="polite" aria-hidden="true">
        <div class="action-loader-card">
            <div class="action-loader-spinner" aria-hidden="true"></div>
            <div class="action-loader-copy">
                <p class="action-loader-title">Please wait</p>
                <p class="action-loader-caption" id="actionLoaderCaption">Working…</p>
            </div>
        </div>
    </div>
    <?php require __DIR__ . '/partials/dashboard-campus-explorer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js"></script>
    <script src="js/model_viewer.js?v=<?= filemtime(__DIR__ . '/js/model_viewer.js') ?>"></script>
    <script src="js/dashboard-campus-explorer.js?v=<?= filemtime(__DIR__ . '/js/dashboard-campus-explorer.js') ?>"></script>
    <script src="js/action-loading.js"></script>
    <script src="js/release-announcement.js"></script>
    <script src="js/page-transition.js"></script>
    <script src="js/dashboard-sidebar.js?v=<?= filemtime(__DIR__ . '/js/dashboard-sidebar.js') ?>"></script>
    <script src="js/profile-image.js?v=<?= filemtime(__DIR__ . '/js/profile-image.js') ?>"></script>
    <script src="js/teacher.js?v=<?= filemtime(__DIR__ . '/js/teacher.js') ?>"></script>
</body>
</html>