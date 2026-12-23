<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}
$admin_name = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/8e3a2f28fd.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
    <link rel="stylesheet" href="css/dashboard-polish.css?v=<?= filemtime(__DIR__ . '/css/dashboard-polish.css') ?>">
    <link rel="stylesheet" href="css/system-ui.css?v=<?= filemtime(__DIR__ . '/css/system-ui.css') ?>">
    <link rel="stylesheet" href="css/campus-explorer.css?v=<?= filemtime(__DIR__ . '/css/campus-explorer.css') ?>">
    <link rel="stylesheet" href="css/action-loading.css">
    <link rel="stylesheet" href="css/facility-schedules.css?v=<?= filemtime(__DIR__ . '/css/facility-schedules.css') ?>">
    <title>Admin Dashboard — ACLC Fatima</title>
</head>
<body>

    <header class="dashboard-header">
        <div class="header-left">
            <img class="school-logo" src="img/logo.jpg" alt="">
            <div class="header-titles">
                <span class="school-name">ACLC College Tacloban - Fatima Campus</span>
                <span class="page-label">Admin Dashboard</span>
            </div>
        </div>
        <div class="header-right">
            <div class="admin-info">
                <i class="fa-solid fa-circle-user"></i>
                <span><?php echo htmlspecialchars($admin_name); ?></span>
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
                <span class="dashboard-eyebrow"><i class="fa-solid fa-sparkles"></i> Campus operations</span>
                <h1 id="dashboardWelcome">Welcome back, <?php echo htmlspecialchars($admin_name); ?></h1>
                <p>Review reservations, manage campus accounts, and keep the ACLC Fatima community running smoothly.</p>
            </div>
            <div class="dashboard-hero-actions">
                <a class="dashboard-shortcut primary" href="index.php#campusEventsTitle"><i class="fa-solid fa-calendar-days"></i> Events calendar</a>
                <a class="dashboard-shortcut" href="index.php"><i class="fa-solid fa-house"></i> Landing page</a>
            </div>
        </section>
        <div class="dashboard-workspace">
            <aside class="dashboard-sidebar" aria-label="Dashboard sections">
                <div class="dashboard-sidebar-header">
                    <span class="dashboard-sidebar-heading-label">Dashboard menu</span>
                    <button class="dashboard-sidebar-toggle" type="button" aria-controls="adminDashboardNav" aria-expanded="true" aria-label="Minimize dashboard menu" title="Minimize dashboard menu">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="tabs-wrapper" id="adminDashboardNav">
                    <div class="tabs">
                        <button class="tab-btn active" data-tab="dashboard">
                            <i class="fa-solid fa-chart-pie"></i><span class="dashboard-sidebar-item-label">Dashboard</span>
                        </button>
                        <button class="tab-btn" data-tab="pending">
                            <i class="fa-solid fa-clock"></i><span class="dashboard-sidebar-item-label">Pending</span>
                            <span class="badge" id="badge-pending"></span>
                        </button>
                        <button class="tab-btn" data-tab="approved">
                            <i class="fa-solid fa-circle-check"></i><span class="dashboard-sidebar-item-label">Approved</span>
                            <span class="badge badge-green" id="badge-approved"></span>
                        </button>
                        <button class="tab-btn" data-tab="rejected">
                            <i class="fa-solid fa-circle-xmark"></i><span class="dashboard-sidebar-item-label">Rejected</span>
                            <span class="badge badge-red" id="badge-rejected"></span>
                        </button>
                        <button class="tab-btn" data-tab="schedule">
                            <i class="fa-solid fa-calendar-days"></i><span class="dashboard-sidebar-item-label">Schedule</span>
                        </button>
                        <button class="tab-btn" data-tab="facility-schedules">
                            <i class="fa-solid fa-building"></i><span class="dashboard-sidebar-item-label">Facility schedules</span>
                        </button>
                        <button class="tab-btn" data-tab="events">
                            <i class="fa-solid fa-clock-rotate-left"></i><span class="dashboard-sidebar-item-label">Event History</span>
                        </button>
                        <button class="tab-btn" data-tab="teachers">
                            <i class="fa-solid fa-chalkboard-user"></i><span class="dashboard-sidebar-item-label">Teachers</span>
                        </button>
                        <button class="tab-btn" data-tab="students">
                            <i class="fa-solid fa-user-graduate"></i><span class="dashboard-sidebar-item-label">Students</span>
                        </button>
                        <button class="tab-btn" data-tab="student-proposals" id="adminStudentProposalTab">
                            <i class="fa-solid fa-file-signature"></i><span class="dashboard-sidebar-item-label">Student Proposals</span>
                            <span class="badge" id="badge-student-proposals"></span>
                        </button>
                        <button class="tab-btn" data-tab="feedback">
                            <i class="fa-solid fa-comments"></i><span class="dashboard-sidebar-item-label">Feedback</span>
                            <span class="badge badge-yellow" id="badge-feedback"></span>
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
                <div class="date-filter" id="dateFilterWrap" style="display:none">
                    <label>From</label>
                    <input type="date" id="dateFrom">
                    <label>To</label>
                    <input type="date" id="dateTo">
                    <button class="filter-btn" id="applyFilter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <button class="filter-btn clear-btn" id="clearFilter"><i class="fa-solid fa-xmark"></i> Clear</button>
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

    <!-- Reject Modal -->
    <div class="modal-overlay" id="rejectModal">
        <div class="modal-box">
            <button class="modal-close" id="rejectClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Reject Reservation</h2>
            <p class="modal-subtitle">Please provide a reason for rejection</p>
            <div class="modal-error" id="rejectError"></div>
            <form id="rejectForm" class="modal-form">
                <input type="hidden" id="rejectReservationId">
                <div class="form-group">
                    <label>Reason</label>
                    <textarea id="rejectionReason" rows="4" placeholder="Explain why this request is being rejected..." required></textarea>
                </div>
                <button type="submit" class="submit-btn" id="rejectSubmit">
                    <span>Confirm Rejection</span>
                    <i class="fa-solid fa-circle-xmark"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- View Proposal Modal -->
    <div class="modal-overlay" id="proposalModal">
        <div class="modal-box modal-box-wide">
            <button class="modal-close" id="proposalClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Reservation Details</h2>
            <div id="proposalContent"></div>
        </div>
    </div>

    <dialog class="proposal-confirm-dialog" id="proposalApprovalDialog" aria-labelledby="proposalApprovalTitle" aria-describedby="proposalApprovalDescription">
        <div class="proposal-confirm-icon" aria-hidden="true"><i class="fa-solid fa-calendar-check"></i></div>
        <p class="proposal-confirm-eyebrow">Final approval</p>
        <h2 id="proposalApprovalTitle">Approve proposal?</h2>
        <p id="proposalApprovalDescription">Approve this proposal and confirm the room reservation?</p>
        <form method="dialog" class="proposal-confirm-actions">
            <button type="submit" class="action-btn proposal-confirm-cancel" value="cancel">Cancel</button>
            <button type="submit" class="action-btn approve-btn" value="approve">
                <i class="fa-solid fa-check" aria-hidden="true"></i> Approve reservation
            </button>
        </form>
    </dialog>

    <!-- Add Teacher Modal -->
    <div class="modal-overlay" id="addTeacherModal">
        <div class="modal-box">
            <button class="modal-close" id="addTeacherClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Add Teacher Account</h2>
            <p class="modal-subtitle">Account will be inactive until you activate it</p>
            <div class="modal-error"   id="addTeacherError"></div>
            <div class="modal-success" id="addTeacherSuccess"></div>
            <form id="addTeacherForm" class="modal-form">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="e.g. Juan dela Cruz" required>
                </div>
                <div class="form-group">
                    <label>User ID</label>
                    <input type="text" name="user_id" placeholder="e.g. TCH002" required>
                </div>
                <div class="form-group">
                    <label>Email <span class="optional">(optional)</span></label>
                    <input type="email" name="email" placeholder="teacher@aclc.edu">
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" placeholder="e.g. Information Technology">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="text" name="password" placeholder="Temporary password" required>
                </div>
                <button type="submit" class="submit-btn" id="addTeacherSubmit">
                    <span>Create Account</span>
                    <i class="fa-solid fa-user-plus"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Teacher CSV Modal -->
    <div class="modal-overlay" id="csvModal">
        <div class="modal-box modal-box-wide">
            <button class="modal-close" id="csvClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Bulk Upload Teachers</h2>
            <p class="modal-subtitle">Upload a CSV with columns: full_name, user_id, email, department</p>
            <div class="modal-error"   id="csvError"></div>
            <div class="modal-success" id="csvSuccess"></div>
            <div class="csv-template">
                <a href="downloads/teacher_template.csv" download class="template-link">
                    <i class="fa-solid fa-download"></i> Download Teacher CSV Template
                </a>
            </div>
            <form id="csvForm" class="modal-form">
                <div class="form-group">
                    <label>CSV File</label>
                    <div class="file-upload-wrap" id="csvFileWrap">
                        <i class="fa-solid fa-file-csv"></i>
                        <span id="csvFileLabel">Click to upload CSV file</span>
                        <input type="file" id="csvFile" accept=".csv">
                    </div>
                </div>
                <button type="submit" class="submit-btn" id="csvSubmit">
                    <span>Preview Accounts</span>
                    <i class="fa-solid fa-eye"></i>
                </button>
            </form>
            <div id="csvPreview"></div>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div class="modal-overlay" id="addStudentModal">
        <div class="modal-box">
            <button class="modal-close" id="addStudentClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Add Student Account</h2>
            <p class="modal-subtitle">Account will be inactive until you activate it</p>
            <div class="modal-error"   id="addStudentError"></div>
            <div class="modal-success" id="addStudentSuccess"></div>
            <form id="addStudentForm" class="modal-form" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="e.g. Pedro Reyes" required>
                </div>
                <div class="form-group">
                    <label>User ID</label>
                    <input type="text" name="user_id" placeholder="e.g. STU002" required>
                </div>
                <div class="form-group">
                    <label>Email <span class="optional">(optional)</span></label>
                    <input type="email" name="email" placeholder="student@aclc.edu">
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" placeholder="e.g. Information Technology">
                </div>
                <div class="form-group">
                    <label>Course / Program <span class="optional">(used to target events)</span></label>
                    <input type="text" name="course" placeholder="e.g. BSIT">
                </div>
                <div class="form-group">
                    <label>Section</label>
                    <input type="text" name="section" placeholder="e.g. BSIT 2A">
                </div>
                <div class="form-group">
                    <label>Adviser</label>
                    <input type="text" name="adviser" placeholder="Student adviser">
                </div>
                <div class="form-group">
                    <label>ID Photo <span class="optional">(JPG, PNG, or WebP; max 5MB)</span></label>
                    <input type="file" name="id_photo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="text" name="password" placeholder="Temporary password" required>
                </div>
                <button type="submit" class="submit-btn" id="addStudentSubmit">
                    <span>Create Account</span>
                    <i class="fa-solid fa-user-plus"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Student CSV Modal -->
    <div class="modal-overlay" id="studentCsvModal">
        <div class="modal-box modal-box-wide">
            <button class="modal-close" id="studentCsvClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Bulk Upload Students</h2>
            <p class="modal-subtitle">Upload a CSV with columns: full_name, user_id, email, course, department; optional: section, adviser</p>
            <div class="modal-error"   id="studentCsvError"></div>
            <div class="modal-success" id="studentCsvSuccess"></div>
            <div class="csv-template">
                <a href="downloads/student_template.csv" download class="template-link">
                    <i class="fa-solid fa-download"></i> Download Student CSV Template
                </a>
            </div>
            <form id="studentCsvForm" class="modal-form">
                <div class="form-group">
                    <label>CSV File</label>
                    <div class="file-upload-wrap" id="studentCsvFileWrap">
                        <i class="fa-solid fa-file-csv"></i>
                        <span id="studentCsvFileLabel">Click to upload CSV file</span>
                        <input type="file" id="studentCsvFile" accept=".csv">
                    </div>
                </div>
                <button type="submit" class="submit-btn" id="studentCsvSubmit">
                    <span>Preview Accounts</span>
                    <i class="fa-solid fa-eye"></i>
                </button>
            </form>
            <div id="studentCsvPreview"></div>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div class="modal-overlay" id="resetPwModal">
        <div class="modal-box">
            <button class="modal-close" id="resetPwClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Reset Password</h2>
            <p class="modal-subtitle">Set a new password for this account</p>
            <div class="modal-error"   id="resetPwError"></div>
            <div class="modal-success" id="resetPwSuccess"></div>
            <form id="resetPwForm" class="modal-form">
                <input type="hidden" id="resetPwTeacherId">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" id="resetPwInput" placeholder="Enter new password" minlength="12" maxlength="72" autocomplete="new-password" required>
                </div>
                <button type="submit" class="submit-btn" id="resetPwSubmit">
                    <span>Reset Password</span>
                    <i class="fa-solid fa-key"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Deactivate Student Modal -->
    <div class="modal-overlay" id="deactivateStudentModal">
        <div class="modal-box">
            <button class="modal-close" id="deactivateStudentClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Deactivate Student</h2>
            <p class="modal-subtitle">Select the reason for deactivation</p>
            <div class="modal-error" id="deactivateStudentError"></div>
            <form id="deactivateStudentForm" class="modal-form">
                <input type="hidden" id="deactivateStudentId">
                <div class="form-group">
                    <label>Reason</label>
                    <select id="deactivateReason" required>
                        <option value="">Select reason</option>
                        <option value="graduated">Graduated</option>
                        <option value="transferred">Transferred</option>
                        <option value="deactivated">Other</option>
                    </select>
                </div>
                <button type="submit" class="submit-btn" id="deactivateStudentSubmit">
                    <span>Confirm Deactivation</span>
                    <i class="fa-solid fa-ban"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Day Reservations Modal -->
    <div class="modal-overlay" id="dayModal">
        <div class="modal-box modal-box-wide">
            <button class="modal-close" id="dayClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title" id="dayModalTitle">Reservations</h2>
            <div id="dayModalContent"></div>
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
                    Hi! I'm your Campus Assistant. I can check facility availability, answer reservation questions, and help with campus information. How can I help you?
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
    <script src="js/facility-schedule-admin.js?v=<?= filemtime(__DIR__ . '/js/facility-schedule-admin.js') ?>"></script>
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
    <script src="js/admin.js?v=<?= filemtime(__DIR__ . '/js/admin.js') ?>"></script>
</body>
</html>