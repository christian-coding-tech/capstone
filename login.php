<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/8e3a2f28fd.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="css/login.css?v=<?= filemtime(__DIR__ . '/css/login.css') ?>">
    <link rel="stylesheet" href="css/system-ui.css?v=<?= filemtime(__DIR__ . '/css/system-ui.css') ?>">
    <link rel="stylesheet" href="css/action-loading.css">
    <title>ACLC Fatima Campus</title>
</head>
<body>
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
            <button class="admin-link" id="loginToggle" type="button" aria-label="Log in to your account">
                <i class="fa-solid fa-circle-user" aria-hidden="true"></i>
                <span>Log in</span>
            </button>
        </header>

        <main class="login-card">
            <div class="content-wrapper landing-content">
                <div class="login-image" id="modelContainer">
                    <div class="model-eyebrow"><i class="fa-solid fa-cube"></i> Explore the campus</div>
                    <button class="model-toggle" id="modelToggle" type="button" aria-controls="modelModal" aria-expanded="false">
                        <span class="model-toggle-icon"><i class="fa-solid fa-cube" aria-hidden="true"></i></span>
                        <span class="model-toggle-copy">
                            <strong>Explore the campus in 3D</strong>
                            <small>Open an interactive view of ACLC Tacloban Campus.</small>
                        </span>
                        <span class="model-toggle-action">View campus <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </button>
                </div>

                <div class="login-container landing-actions">
                    <button class="login-btn nav-btn" id="navBtn">
                        <i class="fa-solid fa-location-dot"></i>Explore campus
                    </button>
                    <button class="login-btn feedback-btn" id="feedbackToggle">
                        <i class="fa-solid fa-clipboard-check"></i>Send feedback
                    </button>
                </div>
            </div>
        </main>
    </div>

    <!-- 3D campus preview and assistant -->
    <div class="modal-overlay model-modal-overlay" id="modelModal" hidden>
        <section class="model-modal-box" role="dialog" aria-modal="true" aria-labelledby="modelModalTitle">
            <button class="modal-close model-modal-close" id="modelClose" type="button" aria-label="Close 3D campus preview">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
            <div class="model-modal-heading">
                <p class="login-kicker">3D campus preview</p>
                <h2 id="modelModalTitle">ACLC Tacloban Campus</h2>
                <p>Explore the campus model or ask the Campus Assistant to find a room and guide you there.</p>
            </div>
            <div class="model-experience">
                <div class="model-frame" id="modelFrame">
                    <div class="model-glow"></div>
                    <canvas id="threeCanvas" class="model-preview"></canvas>
                    <div class="model-loading" id="modelLoading"><span></span> Loading campus model</div>
                    <div class="model-label" id="modelLabel">ACLC Tacloban Campus</div>
                </div>
                <div class="nav-chatbot-panel" id="navChatbotPanel" style="display:none;" role="region" aria-label="Campus Assistant chat" aria-hidden="true">
                    <div class="nav-chatbot-header">
                        <div class="nav-chatbot-title">
                            <i class="fa-solid fa-robot"></i>
                            <span>Campus Assistant</span>
                        </div>
                        <button class="nav-chatbot-minimize" id="navChatbotMinimize" type="button" aria-label="Minimize Campus Assistant">
                            <i class="fa-solid fa-minus"></i>
                        </button>
                    </div>
                    <div class="nav-chatbot-messages" id="navChatbotMessages"></div>
                    <div class="nav-quick-replies" id="navQuickReplies"></div>
                    <div class="nav-chatbot-input-wrap">
                        <input type="text" id="navChatbotInput" placeholder="Type your answer..." aria-label="Message Campus Assistant">
                        <button class="nav-chatbot-send" id="navChatbotSend" type="button" aria-label="Send message">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
                <button class="nav-chatbot-tab" id="navChatbotTab" type="button" style="display:none;" aria-controls="navChatbotPanel" aria-expanded="false" aria-label="Click here to open chat for assistance">
                    <i class="fa-solid fa-robot"></i>
                    <span>Click here to open chat for assistance</span>
                </button>
            </div>
            <p class="model-navigation-status" id="modelNavigationStatus" role="status" aria-live="polite">Campus view · drag to rotate 360°</p>
        </section>
    </div>

    <!-- Login Modal -->
    <div class="modal-overlay" id="loginModal">
        <div class="modal-box">
            <button class="modal-close" id="loginClose"><i class="fa-solid fa-xmark"></i></button>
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
            <a class="forgot-password-link" href="password_reset.php">Forgot your password?</a>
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

    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js"></script>
    <script src="js/model_viewer.js?v=<?= filemtime(__DIR__ . '/js/model_viewer.js') ?>"></script>
    <div class="action-loader" id="actionLoader" role="status" aria-live="polite" aria-hidden="true">
        <div class="action-loader-card">
            <div class="action-loader-spinner" aria-hidden="true"></div>
            <div class="action-loader-copy">
                <p class="action-loader-title">Please wait</p>
                <p class="action-loader-caption" id="actionLoaderCaption">Working…</p>
            </div>
        </div>
    </div>
    <script src="js/campus-time.js?v=<?= filemtime(__DIR__ . '/js/campus-time.js') ?>"></script>
    <script src="js/action-loading.js"></script>
    <script src="js/page-transition.js"></script>
    <script src="js/login.js?v=<?= filemtime(__DIR__ . '/js/login.js') ?>"></script>
</body>
</html>