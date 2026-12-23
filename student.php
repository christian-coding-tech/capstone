<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: index.php');
    exit;
}
$student_name = $_SESSION['user_name'];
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
    <title>Student Dashboard — ACLC Fatima</title>
</head>
<body class="student-dashboard">

    <!-- Header -->
    <header class="dashboard-header">
        <div class="header-left">
            <img class="school-logo" src="img/logo.jpg" alt="">
            <div class="header-titles">
                <span class="school-name">ACLC College Tacloban - Fatima Campus</span>
                <span class="page-label">Student Dashboard</span>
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
                <span><?php echo htmlspecialchars($student_name); ?></span>
            </div>
            <div class="account-notifications" id="accountNotifications"></div>
            <a href="auth/logout.php" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </header>

    <main class="dashboard-main">
        <section class="dashboard-hero" aria-labelledby="dashboardWelcome">
            <div class="dashboard-hero-copy">
                <span class="dashboard-eyebrow"><i class="fa-solid fa-sparkles"></i> Student portal</span>
                <h1 id="dashboardWelcome">Welcome back, <?php echo htmlspecialchars($student_name); ?></h1>
                <p>Keep track of your campus reservation requests and see the latest updates from your school.</p>
            </div>
            <div class="dashboard-hero-actions">
                <button class="dashboard-shortcut" type="button" id="showStudentQr" aria-haspopup="dialog" aria-controls="studentQrModal">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i> My QR code
                </button>
                <button class="dashboard-shortcut primary" type="button" data-student-view="calendar" aria-controls="studentCampusCalendar"><i class="fa-solid fa-calendar-days"></i> Events calendar</button>
                <a class="dashboard-shortcut" href="index.php"><i class="fa-solid fa-house"></i> Landing page</a>
            </div>
        </section>
        <div class="dashboard-workspace">
            <aside class="dashboard-sidebar" aria-label="Student dashboard navigation">
                <div class="dashboard-sidebar-header">
                    <span class="dashboard-sidebar-heading-label">Dashboard menu</span>
                    <button class="dashboard-sidebar-toggle" type="button" aria-controls="studentDashboardNav" aria-expanded="true" aria-label="Minimize dashboard menu" title="Minimize dashboard menu">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="tabs-wrapper" id="studentDashboardNav">
                    <div class="tabs">
                        <button class="dashboard-sidebar-link" type="button" data-student-view="calendar" aria-controls="studentCampusCalendar" aria-current="page"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i><span class="dashboard-sidebar-item-label">Campus calendar</span></button>
                        <button class="dashboard-sidebar-link" type="button" data-student-view="proposals" aria-controls="studentProposals"><i class="fa-solid fa-file-signature" aria-hidden="true"></i><span class="dashboard-sidebar-item-label">Room proposals</span></button>
                        <div class="dashboard-sidebar-divider" role="presentation"></div>
                        <button class="dashboard-sidebar-link student-history-toggle" id="studentHistoryToggle" type="button" data-student-view="history" aria-controls="eventHistory studentEventHistory" aria-expanded="false">
                            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                            <span class="dashboard-sidebar-item-label">Event history</span>
                            <i class="fa-solid fa-chevron-down student-history-chevron" aria-hidden="true"></i>
                        </button>
                        <div class="student-history-tabs" id="eventHistory" hidden>
                            <button class="tab-btn active" type="button" data-history="upcoming" aria-controls="studentEventHistory" aria-pressed="true"><i class="fa-solid fa-hourglass-half"></i><span class="dashboard-sidebar-item-label">On-going / Pre-booked</span></button>
                            <button class="tab-btn" type="button" data-history="attended" aria-controls="studentEventHistory" aria-pressed="false"><i class="fa-solid fa-circle-check"></i><span class="dashboard-sidebar-item-label">Attended</span></button>
                            <button class="tab-btn" type="button" data-history="missed" aria-controls="studentEventHistory" aria-pressed="false"><i class="fa-solid fa-clock-rotate-left"></i><span class="dashboard-sidebar-item-label">Missed / Unable</span></button>
                        </div>
                    </div>
                </div>
                <div class="dashboard-sidebar-actions">
                    <button class="dashboard-sidebar-link" id="dashboardCampusOpen" type="button" aria-controls="dashboardCampusModal" aria-haspopup="dialog" aria-expanded="false">
                        <i class="fa-solid fa-cube" aria-hidden="true"></i><span class="dashboard-sidebar-item-label">3D navigation</span>
                    </button>
                </div>
            </aside>
            <section class="dashboard-workspace-content" aria-label="Student dashboard sections">
                <section class="student-campus-calendar" id="studentCampusCalendar" data-student-section="calendar" aria-labelledby="studentCampusEventsTitle">
                    <div class="student-campus-calendar-heading">
                        <div>
                            <span class="dashboard-eyebrow"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Campus calendar</span>
                            <h2 id="studentCampusEventsTitle">Upcoming campus events</h2>
                        </div>
                        <i class="fa-solid fa-calendar-check student-campus-calendar-icon" aria-hidden="true"></i>
                    </div>
                    <div class="public-calendar-toolbar">
                        <button type="button" id="publicCalPrev" aria-label="Previous month"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                        <strong id="publicCalMonth"></strong>
                        <button type="button" id="publicCalNext" aria-label="Next month"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
                    </div>
                    <div class="public-calendar" id="publicCalendar" aria-label="Campus events calendar"></div>
                    <div class="public-calendar-events" id="publicCalendarEvents" aria-live="polite"><p>Select a date to see its events.</p></div>
                </section>
                <section class="student-proposals" id="studentProposals" data-student-section="proposals" aria-labelledby="studentProposalsTitle" hidden>
                    <div class="student-proposals-heading">
                        <div>
                            <h2 id="studentProposalsTitle">Room reservation proposals</h2>
                            <p>Send a proposal to a teacher for review before it reaches the administrator.</p>
                        </div>
                        <button class="dashboard-shortcut primary" type="button" id="openStudentProposal">
                            <i class="fa-solid fa-file-circle-plus"></i> New proposal
                        </button>
                    </div>
                    <div class="student-proposals-list" id="studentProposalsList" aria-live="polite">
                        <div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i><span>Loading proposals…</span></div>
                    </div>
                </section>
                <section class="student-event-history" id="studentEventHistory" data-student-section="history" aria-labelledby="studentEventHistoryTitle" hidden>
                    <div class="student-event-history-heading">
                        <h2 id="studentEventHistoryTitle">Event history</h2>
                        <p>Review your upcoming, attended, and missed campus events.</p>
                    </div>
                    <div class="tab-content" id="tabContent">
                        <div class="loading-state">
                            <i class="fa-solid fa-spinner fa-spin"></i>
                            <span>Loading...</span>
                        </div>
                    </div>
                </section>
            </section>
        </div>

    </main>

    <?php require __DIR__ . '/partials/profile-image-modal.php'; ?>

    <div class="modal-overlay" id="studentProposalModal" role="dialog" aria-modal="true" aria-labelledby="studentProposalTitle" aria-hidden="true">
        <div class="modal-box">
            <button type="button" class="modal-close" id="studentProposalClose" aria-label="Close proposal form"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title" id="studentProposalTitle">New room reservation proposal</h2>
            <p class="modal-subtitle">A reviewing teacher has 3 days to review this proposal before it is sent to the administrator.</p>
            <div class="modal-error" id="studentProposalError"></div>
            <form class="modal-form" id="studentProposalForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="studentProposalEvent">Event / purpose</label>
                    <input type="text" id="studentProposalEvent" name="event_name" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="studentProposalVenue">Venue</label>
                    <select id="studentProposalVenue" name="venue_id" required><option value="">Select a venue</option></select>
                </div>
                <div class="form-group">
                    <label for="studentReviewerType">Send to</label>
                    <select id="studentReviewerType" name="reviewer_type" required>
                        <option value="adviser">Class or organization adviser</option>
                        <option value="department_head">Department head</option>
                        <option value="subject_teacher">Subject teacher</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="studentReviewer">Reviewing teacher</label>
                    <select id="studentReviewer" name="reviewer_id" required><option value="">Select a teacher</option></select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="studentProposalDate">Date of use</label>
                        <input type="date" id="studentProposalDate" name="date_of_use" required>
                    </div>
                    <div class="form-group">
                        <label for="studentProposalPdf">Proposal PDF <span class="optional">(optional, max 5MB)</span></label>
                        <input type="file" id="studentProposalPdf" name="proposal_pdf" accept="application/pdf,.pdf">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="studentProposalStart">Time start</label>
                        <input type="time" id="studentProposalStart" name="time_start" required>
                    </div>
                    <div class="form-group">
                        <label for="studentProposalEnd">Time end</label>
                        <input type="time" id="studentProposalEnd" name="time_end" required>
                    </div>
                </div>
                <button type="submit" class="submit-btn" id="studentProposalSubmit">
                    <span>Submit proposal</span><i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <div class="modal-overlay qr-modal-overlay" id="studentQrModal" role="dialog" aria-modal="true" aria-labelledby="studentQrTitle" aria-hidden="true" hidden>
        <section class="modal-box qr-modal-box">
            <button type="button" class="modal-close" id="studentQrClose" aria-label="Close student QR code">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
            <h2 class="modal-title" id="studentQrTitle">My student ID QR</h2>
            <p class="modal-subtitle">Show this personal code to an authorized event scanner.</p>
            <div id="accountQrCode" class="account-qr-code" aria-live="polite">Loading QR…</div>
        </section>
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

    <?php require __DIR__ . '/partials/dashboard-campus-explorer.php'; ?>
    <script src="js/campus-time.js?v=<?= filemtime(__DIR__ . '/js/campus-time.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js"></script>
    <script src="js/model_viewer.js?v=<?= filemtime(__DIR__ . '/js/model_viewer.js') ?>"></script>
    <script src="js/dashboard-campus-explorer.js?v=<?= filemtime(__DIR__ . '/js/dashboard-campus-explorer.js') ?>"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
    <script src="js/event-tools.js?v=<?= filemtime(__DIR__ . '/js/event-tools.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/mqtt@5.10.3/dist/mqtt.min.js"></script>
    <script src="js/mqtt-realtime.js"></script>
    <script src="js/events-calendar.js?v=<?= filemtime(__DIR__ . '/js/events-calendar.js') ?>"></script>
    <script src="js/student-events.js?v=<?= filemtime(__DIR__ . '/js/student-events.js') ?>"></script>
    <script src="js/student-proposals.js"></script>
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
    <script src="js/action-loading.js"></script>
    <script src="js/release-announcement.js"></script>
    <script src="js/page-transition.js"></script>
    <script src="js/dashboard-sidebar.js?v=<?= filemtime(__DIR__ . '/js/dashboard-sidebar.js') ?>"></script>
    <script src="js/profile-image.js?v=<?= filemtime(__DIR__ . '/js/profile-image.js') ?>"></script>
</body>
</html>