

document.addEventListener('DOMContentLoaded', () => {

    // ── Ripple effect ──
    document.querySelectorAll('.login-btn').forEach(button => {
        button.addEventListener('click', event => {
            const ripple = document.createElement('span');
            ripple.className = 'ripple';
            button.appendChild(ripple);
            const rect = button.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            ripple.style.width = ripple.style.height = `${size}px`;
            ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
            ripple.style.top  = `${event.clientY - rect.top  - size / 2}px`;
            setTimeout(() => ripple.remove(), 700);
        });
    });

    // ── Modal helpers ──
    function openModal(modal) {
        const wasHidden = modal.hidden;
        modal.hidden = false;
        if (wasHidden) {
            requestAnimationFrame(() => modal.classList.add('active'));
        } else {
            modal.classList.add('active');
        }
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        if (modal.id === 'modelModal') {
            setTimeout(() => {
                if (!modal.classList.contains('active')) modal.hidden = true;
            }, 350);
        }
    }

    // Keep the 3D preview usable independently of the other landing-page controls.
    const modelToggle = document.getElementById('modelToggle');
    const modelModal  = document.getElementById('modelModal');
    const modelClose  = document.getElementById('modelClose');

    function closeModelModal() {
        exitNavMode();
        window.dispatchEvent(new Event('campus:model-close'));
        closeModal(modelModal);
        modelToggle.setAttribute('aria-expanded', 'false');
        modelToggle.focus();
    }

    if (modelToggle && modelModal && modelClose) {
        function openCampusNavigation() {
            modelToggle.setAttribute('aria-expanded', 'true');
            openModal(modelModal);
            window.dispatchEvent(new Event('campus:model-open'));
            enterNavMode();
            modelClose.focus();
        }

        modelToggle.addEventListener('click', openCampusNavigation);
        modelClose.addEventListener('click', closeModelModal);
        modelModal.addEventListener('click', event => {
            if (event.target === modelModal) closeModelModal();
        });
        document.querySelectorAll('[data-open-campus-assistant]').forEach(link => {
            link.addEventListener('click', event => {
                event.preventDefault();
                openCampusNavigation();
            });
        });
    }

    // ── Login modal ──
    const loginModal  = document.getElementById('loginModal');
    const loginToggle = document.getElementById('loginToggle');
    const loginClose  = document.getElementById('loginClose');
    const loginError  = document.getElementById('loginError');
    const loginForm   = document.getElementById('loginForm');
    const loginSubmit = document.getElementById('loginSubmit');
    const togglePw    = document.getElementById('togglePw');
    const pwInput     = document.getElementById('userPassword');

    loginToggle.addEventListener('click', () => openModal(loginModal));
    loginClose.addEventListener('click',  () => closeModal(loginModal));
    loginModal.addEventListener('click', e => { if (e.target === loginModal) closeModal(loginModal); });

    if (togglePw && pwInput) {
        togglePw.addEventListener('click', () => {
            const isText = pwInput.type === 'text';
            pwInput.type = isText ? 'password' : 'text';
            togglePw.setAttribute('aria-label', isText ? 'Show password' : 'Hide password');
            togglePw.setAttribute('aria-pressed', String(!isText));
            const icon = togglePw.querySelector('i');
            if (icon) icon.className = isText ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
        });
    }

    loginForm.addEventListener('submit', async e => {
        e.preventDefault();
        loginError.classList.remove('visible');
        loginSubmit.disabled = true;
        loginSubmit.querySelector('span').textContent = 'Signing in...';
        if (window.ActionLoading) window.ActionLoading.show('Signing in to your account…');
        const formData = new FormData(loginForm);
        try {
            const res  = await fetch('auth/login_handler.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (res.ok && data.success && data.redirect) {
                loginSubmit.querySelector('span').textContent = 'Redirecting...';
                window.PageTransition.navigate(data.redirect);
            } else {
                loginError.textContent = data.message || data.error || 'Unable to sign in. Please try again.';
                loginError.classList.add('visible');
                if (window.ActionLoading) window.ActionLoading.hide();
                loginSubmit.disabled = false;
                loginSubmit.querySelector('span').textContent = 'Sign In';
            }
        } catch {
            loginError.textContent = 'Something went wrong. Please try again.';
            loginError.classList.add('visible');
            if (window.ActionLoading) window.ActionLoading.hide();
            loginSubmit.disabled = false;
            loginSubmit.querySelector('span').textContent = 'Sign In';
        }
    });

    // ── Feedback modal ──
    const feedbackModal   = document.getElementById('feedbackModal');
    const feedbackToggle  = document.getElementById('feedbackToggle');
    const feedbackClose   = document.getElementById('feedbackClose');
    const feedbackForm    = document.getElementById('feedbackForm');
    const feedbackSuccess = document.getElementById('feedbackSuccess');
    const feedbackError   = document.getElementById('feedbackError');

    const overviewFeedback = document.getElementById('overviewFeedback');
    if (overviewFeedback) overviewFeedback.addEventListener('click', () => openModal(feedbackModal));

    feedbackToggle.addEventListener('click', () => openModal(feedbackModal));

    feedbackClose.addEventListener('click', () => {
        closeModal(feedbackModal);
        feedbackSuccess.classList.remove('visible');
        feedbackError.classList.remove('visible');
    });

    feedbackModal.addEventListener('click', e => {
        if (e.target === feedbackModal) {
            closeModal(feedbackModal);
            feedbackSuccess.classList.remove('visible');
            feedbackError.classList.remove('visible');
        }
    });

    feedbackForm.addEventListener('submit', async e => {
        e.preventDefault();
        feedbackSuccess.classList.remove('visible');
        feedbackError.classList.remove('visible');
        const formData = new FormData(feedbackForm);
        try {
            const res  = await fetch('auth/feedback_handler.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                feedbackSuccess.textContent = 'Thank you! Your feedback has been sent.';
                feedbackSuccess.classList.add('visible');
                feedbackForm.reset();
            } else {
                feedbackError.textContent = data.message || 'Failed to send feedback.';
                feedbackError.classList.add('visible');
            }
        } catch {
            feedbackError.textContent = 'Something went wrong. Please try again.';
            feedbackError.classList.add('visible');
        }
    });

    // ══════════════════════════════════════
    // ── Navigation Mode ──
    // ══════════════════════════════════════
    const navPanel    = document.getElementById('navChatbotPanel');
    const navExperience = navPanel.closest('.model-experience');
    const navMessages = document.getElementById('navChatbotMessages');
    const navInput    = document.getElementById('navChatbotInput');
    const navSend     = document.getElementById('navChatbotSend');
    const navMinimize = document.getElementById('navChatbotMinimize');
    const navTab      = document.getElementById('navChatbotTab');
    const navReplies  = document.getElementById('navQuickReplies');
    let navActive = false;

    let navState = {
        step: 'location',
        currentLocation: null,
        floor: null,
        destination: null
    };

    const locations = [
        'Main Building',
        'Cafeteria',
        'Basketball Court',
        'Parking Lot',
        'Gate / Guardhouse'
    ];

    const floors    = ['Ground Floor', '2nd Floor', '3rd Floor', '4th Floor', '5th Floor'];
    const destTypes = ['Teacher', 'Room', 'Venue / Place'];
    const roomOptionsByFloor = {
        'Ground Floor': [
            'Room 101 — Audio Room Office',
            'Room 102 — College Faculty Room',
            'Room 103 — SHS Faculty Room',
            'Room 104 — Admission Office',
            'Room 105 — Conference Room',
            'Room 106 — Finance Room',
            'Room 107 — School Director Room',
            'Room 108 — Managing Director Room',
            'Room 109 — Guidance Office',
            'Room 110 — Classroom 110'
        ],
        '2nd Floor': Array.from({ length: 12 }, (_, index) => `Room ${201 + index} — Classroom`),
        '3rd Floor': [
            'Room 303 — Classroom',
            'Computer Laboratory Room 305',
            'Room 306 — Classroom',
            'Room 307 — SSD-SSG Office',
            'Room 308 — Classroom',
            'Computer Laboratory Room 308',
            'Room 309 — Classroom',
            'Room 310 — Classroom',
            'Room 311 — School Publication Office'
        ]
    };
    const allRoomOptions = Object.keys(roomOptionsByFloor).reduce((options, floor) => {
        return options.concat(roomOptionsByFloor[floor]);
    }, []);

    function getRoomOptions() {
        const floorOptions = roomOptionsByFloor[navState.floor];
        if (!floorOptions || !floorOptions.length) return allRoomOptions;

        const walkthroughChecker = window.CampusModelViewer && window.CampusModelViewer.hasMappedWalkthroughRoute;
        if ((navState.floor === 'Ground Floor' || navState.floor === '2nd Floor')
            && typeof walkthroughChecker === 'function') {
            return floorOptions.filter(room => walkthroughChecker.call(window.CampusModelViewer, room));
        }
        return floorOptions;
    }

    // ── Nav helpers ──
    function navAppendMsg(text, sender) {
        const div = document.createElement('div');
        div.className = `chat-msg ${sender}`;
        const bubble = document.createElement('div');
        bubble.className = 'chat-bubble';
        bubble.textContent = text;
        div.appendChild(bubble);
        navMessages.appendChild(div);
        navMessages.scrollTop = navMessages.scrollHeight;
        return div;
    }

    function navShowTyping() {
        const div = document.createElement('div');
        div.className = 'chat-msg bot';
        div.id = 'navTyping';
        div.innerHTML = `<div class="chat-bubble typing-indicator"><span></span><span></span><span></span></div>`;
        navMessages.appendChild(div);
        navMessages.scrollTop = navMessages.scrollHeight;
    }

    function navRemoveTyping() {
        const t = document.getElementById('navTyping');
        if (t) t.remove();
    }

    function navShowReplies(options, onSelect) {
        navReplies.innerHTML = '';
        navReplies.removeAttribute('aria-busy');
        options.forEach(opt => {
            const btn = document.createElement('button');
            btn.className = 'nav-quick-reply-btn';
            btn.textContent = opt;
            btn.addEventListener('click', async () => {
                if (btn.disabled) return;
                navReplies.querySelectorAll('button').forEach(reply => {
                    reply.disabled = true;
                });
                navReplies.setAttribute('aria-busy', 'true');
                navAppendMsg(opt, 'user');
                try {
                    await onSelect(opt);
                } catch (error) {
                    console.error('Navigation quick reply failed:', error);
                    navRemoveTyping();
                    navAppendMsg('I could not complete that choice. Please try again.', 'bot');
                    navInput.disabled = false;
                    navShowReplies(options, onSelect);
                }
            });
            navReplies.appendChild(btn);
        });
    }

    function navClearReplies() {
        navReplies.innerHTML = '';
        navReplies.removeAttribute('aria-busy');
    }

    async function navBotSay(text, delay = 800) {
        navShowTyping();
        await new Promise(r => setTimeout(r, delay));
        navRemoveTyping();
        navAppendMsg(text, 'bot');
    }

    async function askNavAI(userMessage, context) {
        try {
            const fd = new FormData();
            fd.append('message', userMessage);
            fd.append('nav_context', JSON.stringify(context));
            const res  = await fetch('auth/nav_chatbot_handler.php', { method: 'POST', body: fd });
            const data = await res.json();
            return data.success ? data.reply : "I'm having trouble right now. Please try again.";
        } catch {
            return "I'm having trouble connecting. Please try again.";
        }
    }

    // ── Enter navigation mode ──
    function enterNavMode() {
        if (navActive) return;
        navActive = true;
        navInput.disabled = false;
        setNavChatOpen(false);
        startNavFlow();
    }

    function setNavChatOpen(isOpen) {
        navPanel.style.display = isOpen ? 'flex' : 'none';
        navTab.style.display = navActive && !isOpen ? 'flex' : 'none';
        navExperience.classList.toggle('is-chat-open', isOpen);
        navPanel.setAttribute('aria-hidden', String(!isOpen));
        navTab.setAttribute('aria-expanded', String(isOpen));
        navTab.setAttribute('aria-label', isOpen
            ? 'Campus Assistant chat is open'
            : 'Click here to open chat for assistance');
        if (isOpen) {
            requestAnimationFrame(() => {
                navMessages.scrollTop = navMessages.scrollHeight;
                navInput.focus();
            });
        }
    }

    // ── Exit navigation mode ──
    function exitNavMode() {
        navActive = false;
        setNavChatOpen(false);
        navMessages.innerHTML     = '';
        navReplies.innerHTML      = '';
        navState = { step: 'location', currentLocation: null, floor: null, destination: null };
        navInput.value = '';
        navInput.disabled = true;
    }

    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        if (modelModal.classList.contains('active')) closeModelModal();
    });

    // ── Minimize / restore ──
    navMinimize.addEventListener('click', () => {
        setNavChatOpen(false);
        navTab.focus();
    });

    navTab.addEventListener('click', () => setNavChatOpen(true));

    // ── Navigation flow ──
    async function startNavFlow() {
        navState = { step: 'location', currentLocation: null, floor: null, destination: null };
        navInput.disabled = true;

        await navBotSay('Welcome to the ACLC Tacloban Campus guide.', 500);
        await navBotSay('Choose where you are now for directions, or select "Choose a destination" to browse rooms and campus places.', 800);

        navShowReplies([...locations, 'Choose a destination'], handleLocation);
        navInput.disabled = false;
        navInput.focus();
    }

    async function handleLocation(loc) {
        navClearReplies();
        if (loc === 'Choose a destination') {
            navState.currentLocation = null;
            navState.floor = null;
            navState.step = 'destination';
            await navBotSay('No problem. What would you like to find?', 600);
            navShowReplies(destTypes, handleDestType);
            return;
        }
        navState.currentLocation = loc;

        if (loc === 'Main Building') {
            navState.step = 'floor';
            await navBotSay("Got it — you're at the Main Building. Which floor are you on?", 800);
            navShowReplies(floors, handleFloor);
        } else {
            navState.step = 'destination';
            await navBotSay(`Got it — you're at ${loc}. What are you looking for?`, 800);
            navShowReplies(destTypes, handleDestType);
        }
    }

    async function handleFloor(floor) {
        navClearReplies();
        navState.floor = floor;
        if (navState.destination === 'Room') {
            navState.step = 'details';
            await navBotSay(`Which room would you like to find on the ${floor}?`, 800);
            navShowReplies(getRoomOptions(), handleDetails);
            navInput.disabled = false;
            navInput.focus();
            return;
        }

        navState.step  = 'destination';
        await navBotSay(`You're on the ${floor}. What are you looking for?`, 800);
        navShowReplies(destTypes, handleDestType);
    }

    async function handleDestType(type) {
        navClearReplies();
        const normalizedType = destTypes.find(option => option.toLowerCase() === type.trim().toLowerCase())
            || (['place', 'venue'].includes(type.trim().toLowerCase()) ? 'Venue / Place' : type);
        navState.destination = normalizedType;
        navState.step        = 'details';

        if (normalizedType === 'Room' && !navState.floor) {
            navState.step = 'floor';
            await navBotSay('The 3D model includes all five floors. Room labels are listed for the Ground, 2nd, and 3rd Floors; which would you like to browse?', 800);
            navShowReplies(Object.keys(roomOptionsByFloor), handleFloor);
            navInput.disabled = false;
            navInput.focus();
            return;
        }

        if (normalizedType === 'Room' && !roomOptionsByFloor[navState.floor]) {
            navState.step = 'floor';
            await navBotSay(`The ${navState.floor} is available in the 3D model, but room labels are not listed for it yet. Choose a floor with room labels to browse.`, 800);
            navShowReplies(Object.keys(roomOptionsByFloor), handleFloor);
            navInput.disabled = false;
            navInput.focus();
            return;
        }

        const prompts = {
            'Teacher':       'Which teacher are you looking for? Type their name.',
            'Room':          'Which room are you looking for? Choose a room with an available label.',
            'Venue / Place': 'Which venue or place? (e.g. Library, Admin Lounge, Cafeteria)'
        };

        await navBotSay(prompts[normalizedType], 800);
        navInput.disabled = false;
        navInput.focus();
        if (normalizedType === 'Room') navShowReplies(getRoomOptions(), handleDetails);
    }

    async function handleDetails(details) {
        if (navState.destination === 'Room'
            && (!window.CampusModelViewer || !window.CampusModelViewer.isRoomAvailable(details))) {
            navState.step = 'details';
            await navBotSay('That room is not in the room guide yet. Choose a room with an available label.', 400);
            navShowReplies(getRoomOptions(), handleDetails);
            navInput.disabled = false;
            navInput.focus();
            return;
        }

        let hasRoomModel = false;
        let routeStarted = false;
        if (navState.destination === 'Room') {
            hasRoomModel = window.CampusModelViewer.showRoom(details);
            if (hasRoomModel && window.CampusModelViewer.startGuidedRoute) {
                routeStarted = window.CampusModelViewer.startGuidedRoute(details, {
                    currentLocation: navState.currentLocation,
                    floor: navState.floor
                });
            }
        }

        navState.step = 'directions';
        navInput.disabled = true;

        await navBotSay('Let me find directions for you...', 500);
        navShowTyping();

        const context = {
            currentLocation: navState.currentLocation,
            floor:           navState.floor,
            destinationType: navState.destination,
            destination:     details
        };

        const originParts = [navState.currentLocation, navState.floor].filter(Boolean);
        const origin = originParts.length ? originParts.join(', ') : 'an unspecified campus location';
        const userMsg = `I am at ${origin}. I am looking for ${navState.destination}: ${details}. Give me directions.`;
        const reply   = await askNavAI(userMsg, context);

        navRemoveTyping();
        navAppendMsg(reply, 'bot');

        if (navState.destination === 'Room') {
            navState.step = 'details';
            const roomFollowUp = !hasRoomModel
                ? `I couldn't highlight ${details}, but I can still show you the directions.`
                : routeStarted
                    ? `The path is highlighted from ${origin}. Use W/↑ or the Walk button to move along it at your own pace; drag the 3D view to look around.`
                    : `I found ${details} in the model, but a verified walkthrough route isn't mapped for this room or starting point yet.`;
            await navBotSay(roomFollowUp, 500);
            navShowReplies(['Find another room', 'Back to campus model'], async option => {
                if (option === 'Back to campus model') {
                    navClearReplies();
                    window.CampusModelViewer.showCampus();
                    setNavChatOpen(false);
                    return;
                }
                navState = {
                    step: 'details',
                    currentLocation: context.currentLocation,
                    floor: context.floor,
                    destination: 'Room'
                };
                await navBotSay('Which room would you like to find? Choose a room with an available 3D model.', 400);
                navInput.disabled = false;
                navInput.focus();
                navShowReplies(getRoomOptions(), handleDetails);
            });
            navInput.disabled = false;
            return;
        }

        navState.step = 'destination';
        navShowReplies(['Find another destination', 'Back to campus model'], async option => {
            if (option === 'Back to campus model') {
                navClearReplies();
                window.CampusModelViewer.showCampus();
                setNavChatOpen(false);
                return;
            }
            navState = { step: 'location', currentLocation: null, floor: null, destination: null };
            await startNavFlow();
        });
        navInput.disabled = false;
    }

    async function handleNavInput() {
        const text = navInput.value.trim();
        if (!text || !navActive) return;
        navInput.value = '';
        navClearReplies();
        navAppendMsg(text, 'user');

        if      (navState.step === 'location')    await handleLocation(text);
        else if (navState.step === 'floor')        await handleFloor(text);
        else if (navState.step === 'destination')  await handleDestType(text);
        else if (navState.step === 'details')      await handleDetails(text);
    }

    navSend.addEventListener('click', handleNavInput);
    navInput.addEventListener('keydown', e => { if (e.key === 'Enter') handleNavInput(); });

});