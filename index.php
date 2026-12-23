<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/8e3a2f28fd.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="css/login.css?v=<?= filemtime(__DIR__ . '/css/login.css') ?>">
    <link rel="stylesheet" href="css/system-ui.css?v=<?= filemtime(__DIR__ . '/css/system-ui.css') ?>">
    <link rel="stylesheet" href="css/landing-layout.css?v=<?= filemtime(__DIR__ . '/css/landing-layout.css') ?>">
    <link rel="stylesheet" href="css/action-loading.css">
    <link rel="stylesheet" href="css/facility-schedules.css?v=<?= filemtime(__DIR__ . '/css/facility-schedules.css') ?>">
    <script src="js/landing-mobile.js?v=<?= filemtime(__DIR__ . '/js/landing-mobile.js') ?>" defer></script>
    <title>ACLC Fatima Campus</title>
</head>
<body class="landing-page">
    <div class="background-shape shape1"></div>
    <div class="background-shape shape2"></div>

    <div class="page-shell" id="pageShell">
        <header class="page-header">
            <div class="page-brand">
                <img class="school-brand-logo" src="img/logo.jpg" alt="">
                <div>
                    <h1 class="login-title">ACLC Fatima Campus</h1>
                    <p class="login-subtitle">Explore campus, find events, and share feedback.</p>
                </div>
            </div>
            <div class="page-header-actions">
                <details class="update-log-disclosure">
                    <summary class="update-log-trigger" aria-label="Toggle update log">
                        <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                        <span class="update-log-trigger-label">Updates</span>
                        <i class="fa-solid fa-chevron-down update-log-chevron" aria-hidden="true"></i>
                    </summary>
                    <div class="update-log-panel">
                        <div class="update-log-heading">
                            <div>
                                <p class="login-kicker">Latest improvements</p>
                                <h2 id="updateLogTitle">Update log</h2>
                            </div>
                            <span class="update-log-badge"><i class="fa-solid fa-sparkles"></i> Fresh for campus</span>
                        </div>
                        <ol class="update-log-list">
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-brands fa-android" aria-hidden="true"></i></span>
                                <div>
                                    <h3>ACLC Navigation Android app</h3>
                                    <p>Download the campus app from this page and install it on an Android device.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-key"></i></span>
                                <div>
                                    <h3>Secure account recovery</h3>
                                    <p>Request a one-time password reset link by matching your campus user ID and registered email address.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-cube"></i></span>
                                <div>
                                    <h3>Separate 3D navigation shortcut</h3>
                                    <p>Open the campus explorer from its own sidebar shortcut without changing your dashboard tabs.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-lock"></i></span>
                                <div>
                                    <h3>Account-only event posts</h3>
                                    <p>Approved events have a private post link for signed-in campus accounts; visitors see the calendar listing without post links.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-angles-left"></i></span>
                                <div>
                                    <h3>Customizable dashboard space</h3>
                                    <p>Minimize the dashboard menu to an icon-only side rail on both desktop and mobile.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-table-columns"></i></span>
                                <div>
                                    <h3>Cleaner dashboard navigation</h3>
                                    <p>Student, teacher, and admin dashboards keep navigation in a vertical sidebar beside tab content on both desktop and mobile.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-right-to-bracket"></i></span>
                                <div>
                                    <h3>Clearer sign-in access</h3>
                                    <p>The Log in button is clearly labeled and positioned in the header for easy access on desktop and mobile.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-mobile-screen-button"></i></span>
                                <div>
                                    <h3>Better on mobile</h3>
                                    <p>The landing page and sign-in form adapt to smaller screens without sideways scrolling.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                                <div>
                                    <h3>Smoother experience</h3>
                                    <p>Subtle motion and clearer touch-friendly controls make the portal easier to explore.</p>
                                </div>
                            </li>
                            <li class="update-log-item">
                                <span class="update-log-icon"><i class="fa-solid fa-compass"></i></span>
                                <div>
                                    <h3>Campus tools up front</h3>
                                    <p>Jump into navigation, campus highlights, and feedback right from the home page.</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </details>
                <button class="admin-link" id="loginToggle" type="button" aria-label="Log in to your account">
                    <i class="fa-solid fa-circle-user" aria-hidden="true"></i>
                    <span>Log in</span>
                </button>
            </div>
        </header>

        <main class="login-card">
            <div class="content-wrapper">
                <div class="login-image" id="modelContainer">
                    <button class="model-toggle" id="modelToggle" type="button" aria-controls="modelModal" aria-expanded="false">
                        <span class="model-toggle-badge">
                            <span class="model-toggle-icon"><i class="fa-solid fa-cube" aria-hidden="true"></i></span>
                            <span class="model-toggle-label">Interactive campus tour</span>
                        </span>
                        <span class="model-toggle-copy">
                            <strong>Explore the campus in 3D</strong>
                            <small>Take a closer look at ACLC Tacloban Campus, from the grounds to its key spaces.</small>
                        </span>
                        <span class="model-toggle-action">Start 3D tour <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </button>
                </div>

                <div class="login-container">
                    <p class="login-kicker">Campus portal</p>
                    <h2 class="login-heading">What would you like to do?</h2>
                    <p class="login-copy">Find a place, explore campus events, or send us feedback.</p>
                    <button class="login-btn feedback-btn" id="feedbackToggle">
                        <i class="fa-solid fa-clipboard-check"></i>Send feedback
                    </button>
                    <a class="login-btn app-download-btn" href="downloads/ACLC-Navigation.apk" download="ACLC-Navigation.apk">
                        <i class="fa-solid fa-download" aria-hidden="true"></i>Download ACLC Navigation app
                    </a>
                    <div class="login-trust"><i class="fa-solid fa-shield-halved"></i><span>Built for ACLC Fatima Campus students and staff</span></div>
                </div>
            </div>
        </main>

        <section class="campus-overview" aria-labelledby="campusOverviewTitle">
            <div class="overview-heading">
                <div>
                    <p class="login-kicker">Your campus, at a glance</p>
                    <h2 id="campusOverviewTitle">Quick links</h2>
                </div>
                <span class="overview-status"><i class="fa-solid fa-circle"></i> Portal online</span>
            </div>
            <div class="overview-grid">
                <a class="overview-card" href="#modelToggle" data-open-campus-assistant>
                    <span class="overview-icon overview-blue"><i class="fa-solid fa-location-dot"></i></span>
                    <span><strong>Campus navigation</strong><small>Find buildings, rooms, facilities, and landmarks.</small></span>
                    <i class="fa-solid fa-arrow-up-right-from-square overview-arrow"></i>
                </a>
                <a class="overview-card" href="#modelToggle" data-open-campus-assistant>
                    <span class="overview-icon overview-green"><i class="fa-solid fa-compass"></i></span>
                    <span><strong>Explore key areas</strong><small>Preview the Main Building, Library, Court, and Cafeteria.</small></span>
                    <i class="fa-solid fa-arrow-up-right-from-square overview-arrow"></i>
                </a>
                <a class="overview-card" href="#campusEventsTitle">
                    <span class="overview-icon overview-blue"><i class="fa-solid fa-calendar-days"></i></span>
                    <span><strong>Campus events</strong><small>Browse the campus calendar and upcoming activities.</small></span>
                    <i class="fa-solid fa-arrow-up-right-from-square overview-arrow"></i>
                </a>
                <button class="overview-card" type="button" id="overviewFeedback">
                    <span class="overview-icon overview-amber"><i class="fa-solid fa-message"></i></span>
                    <span><strong>Share feedback</strong><small>Help improve the campus experience for everyone.</small></span>
                    <i class="fa-solid fa-arrow-right overview-arrow"></i>
                </button>
            </div>
            <div class="overview-facts" aria-label="Campus facts">
                <span><i class="fa-solid fa-building"></i> Main Building</span>
                <span><i class="fa-solid fa-book-open"></i> Library</span>
                <span><i class="fa-solid fa-laptop"></i> Computer Labs</span>
                <span><i class="fa-solid fa-basketball"></i> Activity Court</span>
                <span><i class="fa-solid fa-utensils"></i> Cafeteria</span>
            </div>
        </section>

        <section class="landing-events" aria-labelledby="campusEventsTitle">
            <details class="landing-mobile-disclosure landing-events-disclosure">
                <summary class="landing-events-heading">
                <div>
                    <p class="login-kicker">Campus calendar</p>
                    <h2 id="campusEventsTitle">Upcoming campus events</h2>
                </div>
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                </summary>
                <div class="public-calendar-toolbar">
                    <button type="button" id="publicCalPrev" aria-label="Previous month"><i class="fa-solid fa-chevron-left"></i></button>
                    <strong id="publicCalMonth"></strong>
                    <button type="button" id="publicCalNext" aria-label="Next month"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
                <div class="public-calendar" id="publicCalendar" aria-label="Campus events calendar"></div>
                <div class="public-calendar-events" id="publicCalendarEvents" aria-live="polite"><p>Select a date to see its events.</p></div>
            </details>
        </section>

    </div>

    <!-- 3D campus preview and assistant -->
    <div class="modal-overlay model-modal-overlay" id="modelModal" hidden>
        <section class="model-modal-box" role="dialog" aria-modal="true" aria-labelledby="modelModalTitle">
            <button class="modal-close model-modal-close" id="modelClose" type="button" aria-label="Close 3D campus preview">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
            <div class="model-modal-heading">
                <p class="login-kicker model-modal-kicker"><i class="fa-solid fa-compass" aria-hidden="true"></i> Campus explorer · 3D navigation</p>
                <h2 id="modelModalTitle">Explore ACLC Tacloban</h2>
                <p>Explore the campus, ask for room directions, and walk the highlighted route at your own pace.</p>
                <div class="model-modal-hints" aria-label="3D controls">
                    <span><i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i> Drag to rotate</span>
                    <span><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i> Use + / − to zoom</span>
                </div>
            </div>
            <div class="model-experience">
                <div class="model-frame" id="modelFrame">
                    <div class="model-glow"></div>
                    <canvas id="threeCanvas" class="model-preview"></canvas>
                    <div class="model-loading" id="modelLoading">
                        <span class="model-loading-spinner" aria-hidden="true"></span>
                        <span class="model-loading-copy">
                            <strong>Preparing the campus</strong>
                            <small>Loading the interactive 3D guide</small>
                        </span>
                    </div>
                    <div class="model-label" id="modelLabel">ACLC Tacloban Campus</div>
                    <div class="model-walkthrough-hud" id="modelWalkthroughHud" hidden>
                        <span id="modelWalkthroughStatus" role="status" aria-live="polite"></span>
                        <div class="model-walk-controls" aria-label="Walk along the highlighted route">
                            <button id="modelWalkBack" type="button" aria-label="Walk backward along the route" title="Walk backward">
                                <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                            </button>
                            <button id="modelWalkForward" type="button" aria-label="Walk forward along the route" title="Walk forward">
                                <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                                <span>Walk</span>
                            </button>
                        </div>
                        <button id="modelWalkthroughExit" type="button" aria-label="Exit walkthrough and return to the campus view">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            Exit walkthrough
                        </button>
                    </div>
                </div>
                <div class="nav-chatbot-panel" id="navChatbotPanel" style="display:none;" role="region" aria-label="Campus Assistant chat" aria-hidden="true">
                    <div class="nav-chatbot-header">
                        <div class="nav-chatbot-title">
                            <img class="nav-chatbot-logo" src="img/logo.jpg" alt="" aria-hidden="true">
                            <span class="nav-chatbot-title-copy">
                                <strong>Campus Assistant</strong>
                                <small>Rooms, floors &amp; campus directions</small>
                            </span>
                        </div>
                        <button class="nav-chatbot-minimize" id="navChatbotMinimize" type="button" aria-label="Minimize Campus Assistant">
                            <i class="fa-solid fa-minus" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="nav-chatbot-messages" id="navChatbotMessages" aria-live="polite"></div>
                    <div class="nav-quick-replies" id="navQuickReplies" role="group" aria-label="Suggested replies"></div>
                    <div class="nav-chatbot-input-wrap">
                        <input type="text" id="navChatbotInput" placeholder="Choose an option or type your answer..." aria-label="Message Campus Assistant">
                        <button class="nav-chatbot-send" id="navChatbotSend" type="button" aria-label="Send message">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <button class="nav-chatbot-tab" id="navChatbotTab" type="button" style="display:none;" aria-controls="navChatbotPanel" aria-expanded="false" aria-label="Click here to open chat for assistance">
                    <span class="nav-chatbot-tab-icon"><img src="img/logo.jpg" alt="" aria-hidden="true"></span>
                    <span class="nav-chatbot-tab-copy">
                        <strong>Need a campus guide?</strong>
                        <small>Click here to open chat for assistance</small>
                    </span>
                    <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
                </button>
            </div>
            <p class="model-navigation-status" id="modelNavigationStatus" role="status" aria-live="polite">
                <i class="fa-solid fa-hand-pointer" aria-hidden="true"></i>
                Campus view · drag to rotate, then select a floor or landmark below
            </p>
            <section class="facility-schedule-info" id="facilityScheduleInfo" aria-live="polite" hidden>
                <div class="facility-schedule-info-heading">
                    <span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Facility information</span>
                    <h3 id="facilityScheduleTitle"></h3>
                </div>
                <div class="facility-schedule-info-list" id="facilityScheduleList"></div>
            </section>
        </section>
    </div>

    <!-- Login Modal -->
    <div class="modal-overlay" id="loginModal">
        <div class="modal-box">
            <button class="modal-close" id="loginClose"><i class="fa-solid fa-xmark"></i></button>
            <div class="login-modal-brand">
                <img src="img/logo.jpg" alt="" aria-hidden="true">
                <span>ACLC Fatima Campus</span>
            </div>
            <h2 class="modal-title">Welcome Back</h2>
            <p class="modal-subtitle">Sign in to your campus account</p>
            <div class="modal-error" id="loginError"></div>
            <form id="loginForm" class="modal-form">
                <div class="form-group">
                    <label for="userId">User ID</label>
                    <input type="text" id="userId" name="user_id" placeholder="e.g. TCH001" required>
                </div>
                <div class="form-group">
                    <label for="userPassword">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="userPassword" name="password" placeholder="Enter your password" required>
                        <button type="button" class="toggle-pw" id="togglePw" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button type="submit" class="submit-btn" id="loginSubmit">
                    <span>Sign In</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Feedback Modal -->
    <div class="modal-overlay" id="feedbackModal">
        <div class="modal-box">
            <button class="modal-close" id="feedbackClose"><i class="fa-solid fa-xmark"></i></button>
            <h2 class="modal-title">Send Feedback</h2>
            <p class="modal-subtitle">We'd love to hear from you</p>
            <div class="modal-success" id="feedbackSuccess"></div>
            <div class="modal-error" id="feedbackError"></div>
            <form id="feedbackForm" class="modal-form">
                <div class="form-group">
                    <label for="fbName">Name <span class="optional">(optional)</span></label>
                    <input type="text" id="fbName" name="name" placeholder="Your name">
                </div>
                <div class="form-group">
                    <label for="fbEmail">Email <span class="optional">(optional)</span></label>
                    <input type="email" id="fbEmail" name="email" placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label for="fbMessage">Message</label>
                    <textarea id="fbMessage" name="message" rows="4" placeholder="Tell us what you think..." required></textarea>
                </div>
                <button type="submit" class="submit-btn">
                    <span>Send Feedback</span>
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <script src="js/campus-time.js?v=<?= filemtime(__DIR__ . '/js/campus-time.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js"></script>
    <script src="js/model_viewer.js?v=<?= filemtime(__DIR__ . '/js/model_viewer.js') ?>"></script>
    <script src="js/facility-schedule.js?v=<?= filemtime(__DIR__ . '/js/facility-schedule.js') ?>"></script>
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
    <script src="js/page-transition.js"></script>
    <script src="js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/mqtt@5.10.3/dist/mqtt.min.js"></script>
    <script src="js/mqtt-realtime.js?v=<?= filemtime(__DIR__ . '/js/mqtt-realtime.js') ?>"></script>
    <script src="js/events-calendar.js?v=<?= filemtime(__DIR__ . '/js/events-calendar.js') ?>"></script>
</body>
</html>