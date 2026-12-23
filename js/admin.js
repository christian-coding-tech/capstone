document.addEventListener('DOMContentLoaded', () => {

    // ── State ──
    let activeTab = 'dashboard';
    let dateFrom  = '';
    let dateTo    = '';
    const currentDate = CampusTime.todayParts();
    let calYear   = currentDate.year;
    let calMonth  = currentDate.month;
    let calSearch = '';
    let calData   = [];
    let teacherSearch = '';
    let studentSearch = '';

    // ── Elements ──
    const tabBtns         = document.querySelectorAll('.tab-btn');
    const tabContent      = document.getElementById('tabContent');
    const dateFromInput   = document.getElementById('dateFrom');
    const dateToInput     = document.getElementById('dateTo');
    const applyFilter     = document.getElementById('applyFilter');
    const clearFilter     = document.getElementById('clearFilter');
    const dateFilterWrap  = document.getElementById('dateFilterWrap');
    const rejectModal     = document.getElementById('rejectModal');
    const rejectClose     = document.getElementById('rejectClose');
    const rejectForm      = document.getElementById('rejectForm');
    const rejectError     = document.getElementById('rejectError');
    const rejectSubmit    = document.getElementById('rejectSubmit');
    const proposalModal   = document.getElementById('proposalModal');
    const proposalClose   = document.getElementById('proposalClose');
    const proposalContent = document.getElementById('proposalContent');
    const proposalApprovalDialog = document.getElementById('proposalApprovalDialog');
    const addTeacherModal    = document.getElementById('addTeacherModal');
    const addTeacherClose    = document.getElementById('addTeacherClose');
    const addTeacherForm     = document.getElementById('addTeacherForm');
    const addTeacherError    = document.getElementById('addTeacherError');
    const addTeacherSuccess  = document.getElementById('addTeacherSuccess');
    const addTeacherSubmit   = document.getElementById('addTeacherSubmit');
    const csvModal     = document.getElementById('csvModal');
    const csvClose     = document.getElementById('csvClose');
    const csvForm      = document.getElementById('csvForm');
    const csvError     = document.getElementById('csvError');
    const csvSuccess   = document.getElementById('csvSuccess');
    const csvSubmit    = document.getElementById('csvSubmit');
    const csvFile      = document.getElementById('csvFile');
    const csvFileWrap  = document.getElementById('csvFileWrap');
    const csvFileLabel = document.getElementById('csvFileLabel');
    const csvPreview   = document.getElementById('csvPreview');
    const addStudentModal   = document.getElementById('addStudentModal');
    const addStudentClose   = document.getElementById('addStudentClose');
    const addStudentForm    = document.getElementById('addStudentForm');
    const addStudentError   = document.getElementById('addStudentError');
    const addStudentSuccess = document.getElementById('addStudentSuccess');
    const addStudentSubmit  = document.getElementById('addStudentSubmit');
    const studentCsvModal    = document.getElementById('studentCsvModal');
    const studentCsvClose    = document.getElementById('studentCsvClose');
    const studentCsvForm     = document.getElementById('studentCsvForm');
    const studentCsvError    = document.getElementById('studentCsvError');
    const studentCsvSuccess  = document.getElementById('studentCsvSuccess');
    const studentCsvSubmit   = document.getElementById('studentCsvSubmit');
    const studentCsvFile     = document.getElementById('studentCsvFile');
    const studentCsvFileWrap = document.getElementById('studentCsvFileWrap');
    const studentCsvFileLabel = document.getElementById('studentCsvFileLabel');
    const studentCsvPreview  = document.getElementById('studentCsvPreview');
    const resetPwModal   = document.getElementById('resetPwModal');
    const resetPwClose   = document.getElementById('resetPwClose');
    const resetPwForm    = document.getElementById('resetPwForm');
    const resetPwError   = document.getElementById('resetPwError');
    const resetPwSuccess = document.getElementById('resetPwSuccess');
    const resetPwSubmit  = document.getElementById('resetPwSubmit');
    const resetPwInput   = document.getElementById('resetPwInput');
    const deactivateStudentModal  = document.getElementById('deactivateStudentModal');
    const deactivateStudentClose  = document.getElementById('deactivateStudentClose');
    const deactivateStudentForm   = document.getElementById('deactivateStudentForm');
    const deactivateStudentError  = document.getElementById('deactivateStudentError');
    const deactivateStudentSubmit = document.getElementById('deactivateStudentSubmit');
    const dayModal        = document.getElementById('dayModal');
    const dayClose        = document.getElementById('dayClose');
    const dayModalTitle   = document.getElementById('dayModalTitle');
    const dayModalContent = document.getElementById('dayModalContent');
    const chatbotToggle  = document.getElementById('chatbotToggle');
    const chatbotPanel   = document.getElementById('chatbotPanel');
    const chatbotClose   = document.getElementById('chatbotClose');
    const chatbotInput   = document.getElementById('chatbotInput');
    const chatbotSend    = document.getElementById('chatbotSend');
    const chatbotMsgs    = document.getElementById('chatbotMessages');

    // ── Helpers ──
    function openModal(m)  { m.classList.add('active');    document.body.style.overflow = 'hidden'; }
    function closeModal(m) { m.classList.remove('active'); document.body.style.overflow = ''; }

    function confirmProposalApproval() {
        return new Promise(resolve => {
            proposalApprovalDialog.returnValue = '';
            proposalApprovalDialog.addEventListener('close', () => {
                resolve(proposalApprovalDialog.returnValue === 'approve');
            }, { once: true });
            proposalApprovalDialog.showModal();
        });
    }

    async function readUploadResponse(response) {
        const body = await response.text();
        let data;
        try {
            data = JSON.parse(body);
        } catch {
            const plainBody = body.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
            if (response.status === 401 || /authentication|unauthorized|login required/i.test(plainBody)) {
                throw new Error('Authentication required. Sign in again as an administrator, then retry the upload.');
            }
            throw new Error(`Upload server returned an unexpected response (HTTP ${response.status}).`);
        }
        if (response.status === 401 || data.message === 'Unauthorized.') {
            throw new Error('Your administrator session has expired. Sign in again, then retry the upload.');
        }
        return data;
    }

    function formatDate(s) {
        if (!s) return '—';
        return CampusTime.formatDate(s, { year: 'numeric', month: 'long', day: 'numeric' });
    }

    function formatTime(s) {
        if (!s) return '—';
        const [h, m] = s.split(':');
        const hour = parseInt(h);
        return `${hour % 12 || 12}:${m} ${hour >= 12 ? 'PM' : 'AM'}`;
    }

    function formatDateTime(s) {
        if (!s) return '—';
        return CampusTime.formatDateTime(s, { month: 'short' });
    }

    function initials(name) {
        return name.split(' ').map(w => w[0]).join('').substring(0, 2).toUpperCase();
    }

    function loadingHtml() { return `<div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i><span>Loading...</span></div>`; }
    function emptyHtml(msg) { return `<div class="empty-state"><i class="fa-solid fa-inbox"></i><span>${msg}</span></div>`; }
    function errorHtml() { return `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>Something went wrong.</span></div>`; }

    // ── Badges ──
    async function loadBadges() {
        try {
            const res  = await fetch('auth/get_admin_badge_counts.php', { cache: 'no-store' });
            const data = await res.json();
            if (!data.success) return;
            ['pending', 'approved', 'rejected', 'feedback', 'student-proposals'].forEach(k => {
                const b = document.getElementById(`badge-${k}`);
                if (!b) return;
                if (data.counts[k] > 0) { b.textContent = data.counts[k]; b.classList.add('visible'); }
                else { b.textContent = ''; b.classList.remove('visible'); }
            });
        } catch {}
    }

    // ── Tab switching ──
    const noFilterTabs = ['dashboard', 'schedule', 'facility-schedules', 'events', 'teachers', 'students', 'student-proposals'];

    tabBtns.forEach(btn => {
            btn.addEventListener('click', async () => {
                tabBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeTab = btn.dataset.tab;
                dateFilterWrap.style.display = noFilterTabs.includes(activeTab) ? 'none' : 'flex';

                // Clear badge on click
                const badge = document.getElementById(`badge-${activeTab}`);
                if (badge) { badge.textContent = ''; badge.classList.remove('visible'); }

                // Mark tab as seen on server
                const trackableTabs = ['pending', 'approved', 'rejected', 'feedback'];
                if (trackableTabs.includes(activeTab)) {
                    const fd = new FormData();
                    fd.append('tab', activeTab);
                    await fetch('auth/mark_admin_seen.php', { method: 'POST', body: fd });
                }

                loadContent();
            });
        });

    // ── Date Filter ──
    applyFilter.addEventListener('click', () => {
        dateFrom = dateFromInput.value;
        dateTo   = dateToInput.value;
        loadContent();
    });

    clearFilter.addEventListener('click', () => {
        dateFrom = dateTo = '';
        dateFromInput.value = '';
        dateToInput.value   = '';
        loadContent();
    });

    // ── Content Router ──
    function loadContent() {
        const routes = {
            dashboard: loadDashboardStats,
            pending:  loadReservations,
            approved: loadReservations,
            rejected: loadReservations,
            schedule: loadSchedule,
            'facility-schedules': () => FacilityScheduleAdmin.render(tabContent),
            events: () => EventTools.renderEvents(tabContent),
            teachers: loadTeachers,
            students: loadStudents,
            'student-proposals': loadStudentProposals,
            feedback: loadFeedback,
        };
        (routes[activeTab] || loadReservations)();
    }

    let loadingDashboardStats = false;
    let lastDashboardStats = null;
    async function loadDashboardStats(quiet = false) {
        if (loadingDashboardStats) return;
        loadingDashboardStats = true;
        if (!quiet) tabContent.innerHTML = loadingHtml();
        try {
            const response = await fetch('auth/admin_dashboard_stats.php', { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Could not load dashboard statistics.');
            }
            if (activeTab !== 'dashboard') return;

            const serializedData = JSON.stringify(data);
            if (!quiet || serializedData !== lastDashboardStats) {
                tabContent.innerHTML = renderDashboardStats(data);
                animateDashboardNumbers();
                lastDashboardStats = serializedData;
            }
        } catch (error) {
            console.error('Unable to load admin dashboard statistics:', error);
            if (!quiet && activeTab === 'dashboard') {
                tabContent.innerHTML = `<div class="admin-dashboard-error" role="alert">${escapeHtml(error.message || 'Could not load dashboard statistics.')}</div>`;
            }
        } finally {
            loadingDashboardStats = false;
        }
    }

    function renderDashboardStats(data) {
        if (!data.totals || !data.users_by_role || !data.users_by_status
            || !data.reservations_by_status || !data.attendance_by_status || !data.proposals_by_status
            || !Array.isArray(data.registrations_by_month) || !Array.isArray(data.reservations_by_month)) {
            throw new Error('Dashboard statistics returned an invalid response.');
        }

        const formatNumber = value => new Intl.NumberFormat().format(Number(value));
        const animatedNumber = (value, className = '') => {
            const count = Number(value);
            if (!Number.isSafeInteger(count) || count < 0) {
                throw new Error('Dashboard statistics contained an invalid total.');
            }
            return `<strong class="admin-dashboard-animated-number ${className}" data-count-target="${count}">0</strong>`;
        };
        const roleLabels = { admin: 'Administrators', teacher: 'Teachers', student: 'Students' };
        const roleColors = { admin: '#dc3545', teacher: '#315fbd', student: '#159570' };
        const roles = Object.keys(roleLabels).map(role => ({
            label: roleLabels[role],
            color: roleColors[role],
            count: Number(data.users_by_role[role] || 0),
        }));
        const userTotal = Number(data.totals.users);
        if (!Number.isFinite(userTotal) || roles.some(item => !Number.isFinite(item.count) || item.count < 0)) {
            throw new Error('Dashboard statistics contained invalid user counts.');
        }

        let currentDegree = 0;
        const pieSegments = roles.map(item => {
            const start = currentDegree;
            currentDegree += userTotal > 0 ? item.count / userTotal * 360 : 0;
            return `${item.color} ${start}deg ${currentDegree}deg`;
        });
        const pieBackground = userTotal > 0 ? `conic-gradient(${pieSegments.join(', ')})` : '#e7eaf0';
        const roleLegend = roles.map(item => `
            <li>
                <span class="admin-dashboard-legend-swatch" style="background-color:${item.color}" aria-hidden="true"></span>
                <span>${item.label}</span>
                ${animatedNumber(item.count)}
            </li>`).join('');

        const userStatuses = [
            ['active', 'Active', 'active'],
            ['inactive', 'Inactive', 'inactive'],
            ['deactivated', 'Deactivated', 'deactivated'],
        ].map(([key, label, className]) => `
            <span class="admin-dashboard-status admin-dashboard-status-${className}">
                ${label}${animatedNumber(data.users_by_status[key] || 0)}
            </span>`).join('');
        const reservationStatuses = [
            ['pending', 'Pending'],
            ['approved', 'Approved'],
            ['rejected', 'Rejected'],
        ].map(([key, label]) => `
            <span class="admin-dashboard-status admin-dashboard-status-${key}">
                ${label}${animatedNumber(data.reservations_by_status[key] || 0)}
            </span>`).join('');
        const attendanceStatuses = [
            ['registered', 'Registered'],
            ['attended', 'Attended'],
            ['absent', 'Absent'],
            ['unavailable', 'Unable to attend'],
        ].map(([key, label]) => `
            <span class="admin-dashboard-status admin-dashboard-status-${key}">
                ${label}${animatedNumber(data.attendance_by_status[key] || 0)}
            </span>`).join('');
        const proposalStatuses = [
            ['pending_review', 'Awaiting teacher'],
            ['submitted_admin', 'Awaiting admin'],
            ['escalated', 'Escalated'],
            ['approved', 'Approved'],
            ['rejected', 'Rejected'],
        ].map(([key, label]) => `
            <span class="admin-dashboard-status admin-dashboard-status-${key}">
                ${label}${animatedNumber(data.proposals_by_status[key] || 0)}
            </span>`).join('');

        const cards = [
            ['Total users', data.totals.users, 'fa-users'],
            ['Active accounts', data.totals.active_users, 'fa-user-check'],
            ['New users this month', data.totals.new_users_this_month, 'fa-user-plus'],
            ['Sign-ins (30 days)', data.totals.logins_last_30_days, 'fa-right-to-bracket'],
            ['Reservations', data.totals.reservations, 'fa-calendar-check'],
            ['Upcoming events', data.totals.upcoming_events, 'fa-calendar-days'],
            ['Attendance records', data.totals.attendance_records, 'fa-clipboard-check'],
            ['Student proposals', data.totals.student_proposals, 'fa-file-signature'],
            ['Feedback messages', data.totals.feedback, 'fa-comments'],
        ].map(([label, count, icon]) => `
            <article class="admin-dashboard-stat-card">
                <span class="admin-dashboard-stat-icon"><i class="fa-solid ${icon}" aria-hidden="true"></i></span>
                <span class="admin-dashboard-stat-label">${label}</span>
                ${animatedNumber(count, 'admin-dashboard-stat-value')}
            </article>`).join('');

        return `
            <section class="admin-dashboard-overview" aria-labelledby="adminOverviewTitle">
                <header class="admin-dashboard-overview-heading">
                    <div>
                        <p class="admin-dashboard-eyebrow">Campus overview</p>
                        <h2 id="adminOverviewTitle">System statistics</h2>
                    </div>
                    <span>All-time totals · account and reservation trends for the last 12 months</span>
                </header>
                <div class="admin-dashboard-stat-grid">${cards}</div>
                <div class="admin-dashboard-chart-grid">
                    ${renderMonthlyDashboardChart(data.registrations_by_month, 'New user registrations', 'Accounts created each month', 'adminRegistrationChartTitle', 'new users')}
                    ${renderMonthlyDashboardChart(data.reservations_by_month, 'Reservation activity', 'Reservations created each month', 'adminReservationChartTitle', 'reservations')}
                    <section class="admin-dashboard-chart-card" aria-labelledby="adminRoleChartTitle">
                        <div class="admin-dashboard-chart-heading">
                            <div>
                                <h3 id="adminRoleChartTitle">Users by account type</h3>
                                <p>Distribution of all registered accounts</p>
                            </div>
                            <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                        </div>
                        <div class="admin-dashboard-role-chart">
                            <div class="admin-dashboard-pie" role="img" aria-label="Pie chart showing user counts by account type" style="background:${pieBackground}">
                                <div class="admin-dashboard-pie-center">
                                    ${animatedNumber(userTotal)}
                                    <span>Total users</span>
                                </div>
                            </div>
                            <ul class="admin-dashboard-role-legend">${roleLegend}</ul>
                        </div>
                    </section>
                </div>
                <div class="admin-dashboard-breakdown-grid">
                    <section class="admin-dashboard-breakdown" aria-labelledby="adminAccountStatusTitle">
                        <h3 id="adminAccountStatusTitle">Account status</h3>
                        <div class="admin-dashboard-status-list">${userStatuses}</div>
                    </section>
                    <section class="admin-dashboard-breakdown" aria-labelledby="adminReservationStatusTitle">
                        <h3 id="adminReservationStatusTitle">Reservation status</h3>
                        <div class="admin-dashboard-status-list">${reservationStatuses}</div>
                    </section>
                    <section class="admin-dashboard-breakdown" aria-labelledby="adminAttendanceStatusTitle">
                        <h3 id="adminAttendanceStatusTitle">Event attendance</h3>
                        <div class="admin-dashboard-status-list">${attendanceStatuses}</div>
                    </section>
                    <section class="admin-dashboard-breakdown" aria-labelledby="adminProposalStatusTitle">
                        <h3 id="adminProposalStatusTitle">Student proposal status</h3>
                        <div class="admin-dashboard-status-list">${proposalStatuses}</div>
                    </section>
                </div>
            </section>`;
    }

    function renderMonthlyDashboardChart(monthData, title, subtitle, headingId, countLabel) {
        const formatNumber = value => new Intl.NumberFormat().format(Number(value));
        const months = monthData.map(item => {
            const count = Number(item.count);
            if (!Number.isSafeInteger(count) || count < 0) {
                throw new Error('Dashboard statistics contained invalid monthly counts.');
            }
            return { label: String(item.label), count };
        });
        const chartWidth = 760;
        const chartHeight = 270;
        const chartLeft = 44;
        const chartTop = 18;
        const chartBottom = 216;
        const chartPlotHeight = chartBottom - chartTop;
        const chartPlotWidth = chartWidth - chartLeft - 14;
        const maxCount = Math.max(1, ...months.map(item => item.count));
        const slotWidth = chartPlotWidth / Math.max(months.length, 1);
        const barWidth = Math.min(30, slotWidth * 0.62);
        const grid = [0, 1, 2, 3].map(step => {
            const ratio = step / 3;
            const y = chartTop + chartPlotHeight * ratio;
            const value = Math.ceil(maxCount * (1 - ratio));
            return `<line x1="${chartLeft}" y1="${y}" x2="${chartWidth - 14}" y2="${y}" />
                <text x="${chartLeft - 8}" y="${y + 4}" text-anchor="end">${value}</text>`;
        }).join('');
        const bars = months.map((item, index) => {
            const height = item.count > 0 ? item.count / maxCount * chartPlotHeight : 0;
            const x = chartLeft + index * slotWidth + (slotWidth - barWidth) / 2;
            const y = chartBottom - height;
            const label = escapeHtml(item.label);
            const quantityLabel = item.count === 1 ? countLabel.replace(/s$/, '') : countLabel;
            return `<g>
                <title>${label}: ${formatNumber(item.count)} ${escapeHtml(quantityLabel)}</title>
                <rect class="admin-dashboard-bar" style="animation-delay:${index * 35}ms" x="${x}" y="${y}" width="${barWidth}" height="${height}" rx="5"></rect>
                <text class="admin-dashboard-bar-value" x="${x + barWidth / 2}" y="${Math.max(chartTop + 10, y - 7)}" text-anchor="middle">${item.count}</text>
                <text class="admin-dashboard-month-label" x="${x + barWidth / 2}" y="${chartBottom + 24}" text-anchor="middle">${label}</text>
            </g>`;
        }).join('');

        return `
            <section class="admin-dashboard-chart-card" aria-labelledby="${headingId}">
                <div class="admin-dashboard-chart-heading">
                    <div>
                        <h3 id="${headingId}">${escapeHtml(title)}</h3>
                        <p>${escapeHtml(subtitle)}</p>
                    </div>
                    <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                </div>
                <div class="admin-dashboard-chart-scroll">
                    <svg class="admin-dashboard-registration-chart" viewBox="0 0 ${chartWidth} ${chartHeight}" role="img" aria-label="Bar chart showing ${escapeHtml(title.toLowerCase())} over the last 12 months">
                        <g class="admin-dashboard-chart-grid">${grid}</g>
                        ${bars}
                    </svg>
                </div>
            </section>`;
    }

    function animateDashboardNumbers() {
        const numbers = tabContent.querySelectorAll('[data-count-target]');
        const formatter = new Intl.NumberFormat();
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        numbers.forEach(element => {
            const target = Number(element.dataset.countTarget);
            if (!Number.isSafeInteger(target) || target < 0) {
                throw new Error('Dashboard statistics contained an invalid total.');
            }
            if (reduceMotion || target === 0) {
                element.textContent = formatter.format(target);
                return;
            }

            const startTime = performance.now();
            const duration = 720;
            const update = now => {
                const progress = Math.min((now - startTime) / duration, 1);
                const easedProgress = 1 - Math.pow(1 - progress, 3);
                element.textContent = formatter.format(Math.round(target * easedProgress));
                if (progress < 1) requestAnimationFrame(update);
            };
            requestAnimationFrame(update);
        });
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[char]));
    }

    // ── Reservation cache for view modal ──
    let reservationCache = {};
    let loadingReservations = false;
    let lastReservationData = null;
        
    // ── Reservations ──
    async function loadReservations(quiet = false) {
        if (loadingReservations) return;
        loadingReservations = true;
        if (!quiet) tabContent.innerHTML = loadingHtml();
        const requestTab = activeTab;
        let url = `auth/get_all_reservations.php?status=${activeTab}`;
        if (dateFrom) url += `&date_from=${dateFrom}`;
        if (dateTo)   url += `&date_to=${dateTo}`;
        try {
            const res  = await fetch(url, { cache: 'no-store' });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Could not load reservations.');
            if (activeTab !== requestTab) return;
            if (!data.success || data.data.length === 0) {
                if (!quiet || JSON.stringify(lastReservationData) !== JSON.stringify(data.data)) {
                    lastReservationData = data.data;
                    tabContent.innerHTML = emptyHtml('No reservations found.');
                }
                return;
            }

            reservationCache = {};
            data.data.forEach(r => { reservationCache[r.id] = r; });
            if (!quiet || JSON.stringify(lastReservationData) !== JSON.stringify(data.data)) {
                tabContent.innerHTML = data.data.map(buildReservationCard).join('');
                lastReservationData = data.data;
            }
        } catch (error) {
            if (!quiet) tabContent.innerHTML = errorHtml();
            else console.error('Unable to refresh admin reservations:', error);
        } finally {
            loadingReservations = false;
        }
    }

    let loadingStudentProposals = false;
    let lastStudentProposalData = null;
    async function loadStudentProposals(quiet = false) {
        if (loadingStudentProposals) return;
        loadingStudentProposals = true;
        if (!quiet) tabContent.innerHTML = loadingHtml();
        const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[char]));
        try {
            const response = await fetch('auth/student_proposals.php?action=list', { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load student proposals.');
            if (activeTab !== 'student-proposals') return;
            const serializedData = JSON.stringify(data.data);
            if (!quiet || serializedData !== lastStudentProposalData) {
                if (!data.data.length) {
                    tabContent.innerHTML = emptyHtml('No student proposals are awaiting administrator review.');
                } else {
                    tabContent.innerHTML = data.data.map(proposal => {
                        const status = proposal.status === 'escalated' ? 'Escalated' : 'Teacher reviewed';
                        const reason = proposal.status === 'escalated'
                            ? `<div class="rejection-reason"><strong><i class="fa-solid fa-triangle-exclamation"></i> Escalation reason</strong>${escape(proposal.escalation_reason)}</div>`
                            : '';
                        const pdf = proposal.proposal_pdf
                            ? `<a class="proposal-file-link" href="uploads/proposals/${encodeURIComponent(proposal.proposal_pdf)}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf"></i> View proposal PDF</a>`
                            : '';
                        return `<article class="request-card proposal-review-card">
                            <div class="card-left">
                                <div class="card-teacher"><i class="fa-solid fa-user-graduate"></i> ${escape(proposal.student_name)}</div>
                                <div class="card-venue">${escape(proposal.event_name)}</div>
                                <div class="card-event">${escape(proposal.venue_name)} · Reviewed by ${escape(proposal.reviewer_name)} (${escape(proposal.reviewer_type.replace('_', ' '))})</div>
                                <div class="card-meta"><span><i class="fa-solid fa-calendar"></i> ${escape(formatDate(proposal.date_of_use))}</span>
                                <span><i class="fa-solid fa-clock"></i> ${escape(formatTime(proposal.time_start))} – ${escape(formatTime(proposal.time_end))}</span>
                                <span><i class="fa-solid fa-paper-plane"></i> Submitted ${escape(formatDateTime(proposal.created_at))}</span></div>
                                ${reason}${pdf}
                            </div>
                            <div class="card-right">
                                <span class="status-pill proposal-status" data-status="${escape(proposal.status)}">${status}</span>
                                <div class="card-actions">
                                    <button class="action-btn approve-btn" data-admin-proposal-approve="${Number(proposal.id)}"><i class="fa-solid fa-check"></i> Approve reservation</button>
                                    <button class="action-btn reject-btn" data-admin-proposal-reject="${Number(proposal.id)}"><i class="fa-solid fa-xmark"></i> Reject</button>
                                </div>
                            </div>
                        </article>`;
                    }).join('');
                }
                lastStudentProposalData = serializedData;
            }
        } catch (error) {
            if (!quiet) tabContent.innerHTML = `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>${escape(error.message)}</span></div>`;
            else console.error('Unable to refresh admin student proposals:', error);
        } finally {
            loadingStudentProposals = false;
        }
    }

    tabContent.addEventListener('click', async event => {
        const approveButton = event.target.closest('[data-admin-proposal-approve]');
        const rejectButton = event.target.closest('[data-admin-proposal-reject]');
        if (!approveButton && !rejectButton) return;
        const reason = rejectButton ? window.prompt('Enter the required reason for rejecting this proposal:') : '';
        if (rejectButton && (!reason || !reason.trim())) {
            if (reason !== null) window.alert('A rejection reason is required.');
            return;
        }
        if (approveButton && !(await confirmProposalApproval())) return;
        const button = approveButton || rejectButton;
        const form = new FormData();
        form.append('action', approveButton ? 'approve' : 'reject');
        form.append('proposal_id', button.dataset.adminProposalApprove || button.dataset.adminProposalReject);
        if (rejectButton) form.append('reason', reason.trim());
        button.disabled = true;
        try {
            const response = await fetch('auth/student_proposals.php', { method: 'POST', body: form });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Could not update proposal.');
            loadStudentProposals();
            loadBadges();
        } catch (error) {
            window.alert(error.message);
            button.disabled = false;
        }
    });

    function buildReservationCard(r) {
        const pillClass = { pending: 'pill-pending', approved: 'pill-approved', rejected: 'pill-rejected' }[r.status];
        const pillLabel = { pending: 'Pending', approved: 'Approved', rejected: 'Rejected' }[r.status];
        const rJson     = JSON.stringify(r).replace(/'/g, "\\'").replace(/"/g, '&quot;');

        let actions = '';
        if (r.status === 'pending') {
            actions = `
                <div class="card-actions">
                    <button class="action-btn" onclick="viewProposalById(${r.id})">
                        <i class="fa-solid fa-eye"></i> View
                    </button>
                    <button class="action-btn approve-btn" onclick="approveReservation(${r.id})">
                        <i class="fa-solid fa-check"></i> Approve
                    </button>
                    <button class="action-btn reject-btn" onclick="openReject(${r.id})">
                        <i class="fa-solid fa-xmark"></i> Reject
                    </button>
                </div>`;
        } else {
            const safeId = r.id;
            actions = `
                <div class="card-actions">
                    <button class="action-btn" onclick="viewProposalById(${safeId})">
                        <i class="fa-solid fa-eye"></i> View
                    </button>
                </div>`;
        }

        let rejHtml = r.status === 'rejected' && r.rejection_reason ? `
            <div class="rejection-reason">
                <strong><i class="fa-solid fa-circle-xmark"></i> Rejection Reason</strong>
                ${r.rejection_reason}
            </div>` : '';

        let approvedHtml = r.status === 'approved' && r.approved_by_name ? `
            <span><i class="fa-solid fa-circle-check"></i> Approved by ${r.approved_by_name} on ${formatDateTime(r.approved_at)}</span>` : '';

        return `
            <div class="request-card">
                <div class="card-left">
                    <div class="card-teacher"><i class="fa-solid fa-chalkboard-user"></i> ${r.teacher_name}</div>
                    <div class="card-venue">${r.venue_name}</div>
                    <div class="card-event">${r.event_name}</div>
                    <div class="card-meta">
                        <span><i class="fa-solid fa-calendar"></i> ${formatDate(r.date_of_use)}</span>
                        <span><i class="fa-solid fa-clock"></i> ${formatTime(r.time_start)} — ${formatTime(r.time_end)}</span>
                        <span><i class="fa-solid fa-paper-plane"></i> Submitted ${formatDateTime(r.created_at)}</span>
                        ${approvedHtml}
                    </div>
                    ${rejHtml}
                </div>
                <div class="card-right">
                    <span class="status-pill ${pillClass}">${pillLabel}</span>
                    ${actions}
                </div>
            </div>`;
    }

    // ── Approve ──
    window.approveReservation = async function(id) {
        if (!confirm('Approve this reservation?')) return;
        const fd = new FormData();
        fd.append('reservation_id', id);
        fd.append('action', 'approved');
        try {
            const res  = await fetch('auth/update_reservation.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                loadContent();
                loadBadges();
                if (data.warning) window.CampusRealtime.notify(data.warning);
            }
            else alert(data.message);
        } catch { alert('Something went wrong.'); }
    };

    // ── Reject ──
    window.openReject = function(id) {
        document.getElementById('rejectReservationId').value = id;
        rejectError.classList.remove('visible');
        rejectForm.reset();
        openModal(rejectModal);
    };

    rejectClose.addEventListener('click', () => closeModal(rejectModal));
    rejectModal.addEventListener('click', e => { if (e.target === rejectModal) closeModal(rejectModal); });

    rejectForm.addEventListener('submit', async e => {
        e.preventDefault();
        rejectError.classList.remove('visible');
        rejectSubmit.disabled = true;
        rejectSubmit.querySelector('span').textContent = 'Submitting...';
        const fd = new FormData();
        fd.append('reservation_id', document.getElementById('rejectReservationId').value);
        fd.append('action', 'rejected');
        fd.append('rejection_reason', document.getElementById('rejectionReason').value);
        try {
            const res  = await fetch('auth/update_reservation.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                closeModal(rejectModal);
                loadContent();
                loadBadges();
                if (data.warning) window.CampusRealtime.notify(data.warning);
            }
            else { rejectError.textContent = data.message; rejectError.classList.add('visible'); }
        } catch { rejectError.textContent = 'Something went wrong.'; rejectError.classList.add('visible'); }
        finally { rejectSubmit.disabled = false; rejectSubmit.querySelector('span').textContent = 'Confirm Rejection'; }
    });

    window.viewProposalById = function(id) {
        const r = reservationCache[id];
        if (!r) { alert('Could not load reservation details.'); return; }
        window.viewProposal(r);
    };
    
    // ── View Proposal ──
    window.viewProposal = function(r) {
        const pdfHtml = r.proposal_pdf
            ? `<a class="pdf-link" href="uploads/proposals/${r.proposal_pdf}" target="_blank"><i class="fa-solid fa-file-pdf"></i> View Uploaded Proposal PDF</a>`
            : '';
        const approvedHtml = r.approved_by_name
            ? `<div class="detail-row"><span>Approved By</span><span>${r.approved_by_name}</span></div>
               <div class="detail-row"><span>Approved At</span><span>${formatDateTime(r.approved_at)}</span></div>`
            : '';
        proposalContent.innerHTML = `
            <div class="proposal-detail-box">
                <div class="detail-row"><span>Teacher</span><span>${r.teacher_name}</span></div>
                <div class="detail-row"><span>Venue</span><span>${r.venue_name}</span></div>
                <div class="detail-row"><span>Event</span><span>${r.event_name}</span></div>
                <div class="detail-row"><span>Date of Use</span><span>${formatDate(r.date_of_use)}</span></div>
                <div class="detail-row"><span>Time</span><span>${formatTime(r.time_start)} — ${formatTime(r.time_end)}</span></div>
                <div class="detail-row"><span>Submitted</span><span>${formatDateTime(r.created_at)}</span></div>
                <div class="detail-row"><span>Status</span><span>${r.status.charAt(0).toUpperCase() + r.status.slice(1)}</span></div>
                ${approvedHtml}
                ${pdfHtml}
            </div>`;
        openModal(proposalModal);
    };

    proposalClose.addEventListener('click', () => closeModal(proposalModal));
    proposalModal.addEventListener('click', e => { if (e.target === proposalModal) closeModal(proposalModal); });

    // ── Teachers Tab ──
    async function loadTeachers() {
        tabContent.innerHTML = loadingHtml();
        try {
            let url = `auth/manage_teachers.php?action=get`;
            if (teacherSearch) url += `&search=${encodeURIComponent(teacherSearch)}`;
            const res  = await fetch(url);
            const data = await res.json();

            const toolbar = `
                <div class="teacher-toolbar">
                    <div class="toolbar-actions">
                        <button class="toolbar-btn primary" id="openAddTeacher">
                            <i class="fa-solid fa-user-plus"></i> Add Teacher
                        </button>
                        <button class="toolbar-btn" id="openCsv">
                            <i class="fa-solid fa-file-csv"></i> Bulk Upload CSV
                        </button>
                    </div>
                    <div class="cal-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" placeholder="Search teachers..." id="teacherSearchInput" value="${teacherSearch}">
                    </div>
                </div>`;

            tabContent.innerHTML = toolbar + ((!data.success || data.data.length === 0)
                ? emptyHtml('No teacher accounts yet.')
                : data.data.map(buildTeacherCard).join(''));

            document.getElementById('openAddTeacher').addEventListener('click', () => {
                addTeacherForm.reset();
                addTeacherError.classList.remove('visible');
                addTeacherSuccess.classList.remove('visible');
                openModal(addTeacherModal);
            });

            document.getElementById('openCsv').addEventListener('click', () => {
                csvForm.reset();
                csvFileLabel.textContent = 'Click to upload CSV file';
                csvFileWrap.classList.remove('has-file');
                csvPreview.innerHTML = '';
                csvError.classList.remove('visible');
                csvSuccess.classList.remove('visible');
                openModal(csvModal);
            });

            let searchTimer;
            document.getElementById('teacherSearchInput').addEventListener('input', e => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    teacherSearch = e.target.value.trim();
                    loadTeachers();
                }, 400);
            });

        } catch { tabContent.innerHTML = errorHtml(); }
    }

    function buildTeacherCard(t) {
        const statusClass = { active: 'status-active', inactive: 'status-inactive', deactivated: 'status-deactivated' }[t.status];
        const statusLabel = { active: 'Active', inactive: 'Inactive', deactivated: 'Deactivated' }[t.status];

        const toggleBtn = t.status === 'active'
            ? `<button class="action-btn deactivate-btn" onclick="toggleTeacher(${t.id},'deactivated')"><i class="fa-solid fa-ban"></i> Deactivate</button>`
            : `<button class="action-btn activate-btn" onclick="toggleTeacher(${t.id},'active')"><i class="fa-solid fa-circle-check"></i> Activate</button>`;

        const pendingEmailHtml = t.pending_email ? `
            <div class="pending-email-notice">
                <i class="fa-solid fa-envelope"></i>
                Pending: <strong>${t.pending_email}</strong>
                <button class="action-btn activate-btn" style="padding:4px 10px;font-size:0.75rem;" onclick="approveEmail(${t.id})">Approve</button>
                <button class="action-btn reject-btn"   style="padding:4px 10px;font-size:0.75rem;" onclick="rejectEmail(${t.id})">Reject</button>
            </div>` : '';

        return `
            <div class="teacher-card">
                <div class="teacher-card-left">
                    <div class="teacher-avatar">${initials(t.full_name)}</div>
                    <div>
                        <div class="teacher-name">${t.full_name}</div>
                        <div class="teacher-uid">${t.user_id}</div>
                        <div class="teacher-uid">${t.department || 'Department not set'}</div>
                        <div class="teacher-email">${t.email || 'No email'}</div>
                        ${pendingEmailHtml}
                    </div>
                </div>
                <div class="teacher-card-right">
                    <span class="status-badge ${statusClass}">${statusLabel}</span>
                    <div class="card-actions">
                        ${toggleBtn}
                        <button class="action-btn" onclick="setTeacherDepartment(${t.id})"><i class="fa-solid fa-building"></i> Department</button>
                        <button class="action-btn" onclick="openResetPw(${t.id})">
                            <i class="fa-solid fa-key"></i> Reset PW
                        </button>
                    </div>
                </div>
            </div>`;
    }

    window.toggleTeacher = async function(id, status) {
        if (!confirm(`${status === 'active' ? 'Activate' : 'Deactivate'} this account?`)) return;
        const fd = new FormData();
        fd.append('action', 'toggle_status');
        fd.append('id', id);
        fd.append('status', status);
        const res  = await fetch('auth/manage_teachers.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) loadTeachers();
        else alert(data.message);
    };

    window.approveEmail = async function(id) {
        const fd = new FormData();
        fd.append('action', 'approve_email');
        fd.append('id', id);
        const res  = await fetch('auth/manage_teachers.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) loadTeachers();
    };

    window.rejectEmail = async function(id) {
        const fd = new FormData();
        fd.append('action', 'reject_email');
        fd.append('id', id);
        const res  = await fetch('auth/manage_teachers.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) loadTeachers();
    };

    // ── Add Teacher ──
    addTeacherClose.addEventListener('click', () => closeModal(addTeacherModal));
    addTeacherModal.addEventListener('click', e => { if (e.target === addTeacherModal) closeModal(addTeacherModal); });

    addTeacherForm.addEventListener('submit', async e => {
        e.preventDefault();
        addTeacherError.classList.remove('visible');
        addTeacherSuccess.classList.remove('visible');
        addTeacherSubmit.disabled = true;
        addTeacherSubmit.querySelector('span').textContent = 'Creating...';
        const fd = new FormData(addTeacherForm);
        fd.append('action', 'add');
        try {
            const res  = await fetch('auth/manage_teachers.php', { method: 'POST', body: fd });
            const data = await readUploadResponse(res);
            if (data.success) {
                addTeacherSuccess.textContent = data.message;
                addTeacherSuccess.classList.add('visible');
                addTeacherForm.reset();
                loadTeachers();
            } else {
                addTeacherError.textContent = data.message;
                addTeacherError.classList.add('visible');
            }
        } catch {
            addTeacherError.textContent = 'Something went wrong.';
            addTeacherError.classList.add('visible');
        } finally {
            addTeacherSubmit.disabled = false;
            addTeacherSubmit.querySelector('span').textContent = 'Create Account';
        }
    });

    // ── Teacher CSV ──
    csvClose.addEventListener('click', () => closeModal(csvModal));
    csvModal.addEventListener('click', e => { if (e.target === csvModal) closeModal(csvModal); });

    csvFile.addEventListener('change', () => {
        if (csvFile.files.length > 0) { csvFileLabel.textContent = csvFile.files[0].name; csvFileWrap.classList.add('has-file'); }
    });

    csvForm.addEventListener('submit', async e => {
        e.preventDefault();
        csvError.classList.remove('visible');
        csvSuccess.classList.remove('visible');
        csvPreview.innerHTML = '';
        if (!csvFile.files.length) { csvError.textContent = 'Please select a CSV file.'; csvError.classList.add('visible'); return; }
        csvSubmit.disabled = true;
        csvSubmit.querySelector('span').textContent = 'Reading...';
        const fd = new FormData();
        fd.append('action', 'csv');
        fd.append('csv_file', csvFile.files[0]);
        try {
            const res  = await fetch('auth/manage_teachers.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) { csvError.textContent = data.message; csvError.classList.add('visible'); return; }
            if (!data.preview.length) { csvError.textContent = 'No valid rows found.'; csvError.classList.add('visible'); return; }
            csvPreview.innerHTML = buildCsvPreviewHtml(data.preview, 'teacher');
            document.getElementById('confirmCsvBtn').addEventListener('click', async () => {
                try {
                    await confirmCsv('auth/manage_teachers.php', data.preview, csvSuccess, csvError);
                    loadTeachers();
                } catch (error) {
                    csvError.textContent = error.message || 'Could not create accounts.';
                    csvError.classList.add('visible');
                }
            });
        } catch (error) { csvError.textContent = error.message || 'Something went wrong.'; csvError.classList.add('visible'); }
        finally { csvSubmit.disabled = false; csvSubmit.querySelector('span').textContent = 'Preview Accounts'; }
    });

    // ── Students Tab ──
    async function loadStudents() {
        tabContent.innerHTML = loadingHtml();
        try {
            let url = `auth/manage_students.php?action=get`;
            if (studentSearch) url += `&search=${encodeURIComponent(studentSearch)}`;
            const res  = await fetch(url);
            const data = await res.json();

            const toolbar = `
                <div class="teacher-toolbar">
                    <div class="toolbar-actions">
                        <button class="toolbar-btn primary" id="openAddStudent">
                            <i class="fa-solid fa-user-plus"></i> Add Student
                        </button>
                        <button class="toolbar-btn" id="openStudentCsv">
                            <i class="fa-solid fa-file-csv"></i> Bulk Upload CSV
                        </button>
                    </div>
                    <div class="cal-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" placeholder="Search students..." id="studentSearchInput" value="${studentSearch}">
                    </div>
                </div>`;

            tabContent.innerHTML = toolbar + ((!data.success || data.data.length === 0)
                ? emptyHtml('No student accounts yet.')
                : data.data.map(buildStudentCard).join(''));

            document.getElementById('openAddStudent').addEventListener('click', () => {
                addStudentForm.reset();
                addStudentError.classList.remove('visible');
                addStudentSuccess.classList.remove('visible');
                openModal(addStudentModal);
            });

            document.getElementById('openStudentCsv').addEventListener('click', () => {
                studentCsvForm.reset();
                studentCsvFileLabel.textContent = 'Click to upload CSV file';
                studentCsvFileWrap.classList.remove('has-file');
                studentCsvPreview.innerHTML = '';
                studentCsvError.classList.remove('visible');
                studentCsvSuccess.classList.remove('visible');
                openModal(studentCsvModal);
            });

            let searchTimer;
            document.getElementById('studentSearchInput').addEventListener('input', e => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    studentSearch = e.target.value.trim();
                    loadStudents();
                }, 400);
            });

        } catch { tabContent.innerHTML = errorHtml(); }
    }

    function buildStudentCard(s) {
        const statusClass = { active: 'status-active', inactive: 'status-inactive', deactivated: 'status-deactivated' }[s.status];
        const statusLabel = { active: 'Active', inactive: 'Inactive', deactivated: 'Deactivated' }[s.status];

        const reasonBadge = s.deactivation_reason
            ? `<span class="deactivation-badge">${s.deactivation_reason}</span>` : '';

        const actionBtns = s.status === 'active'
            ? `<button class="action-btn deactivate-btn" onclick="openDeactivateStudent(${s.id})"><i class="fa-solid fa-ban"></i> Deactivate</button>`
            : `<button class="action-btn activate-btn" onclick="toggleStudent(${s.id},'active')"><i class="fa-solid fa-circle-check"></i> Activate</button>`;

        return `
            <div class="teacher-card">
                <div class="teacher-card-left">
                    <div class="teacher-avatar" style="background:linear-gradient(135deg,#1d9e75,#0f6e56)">${initials(s.full_name)}</div>
                    <div>
                        <div class="teacher-name">${s.full_name}</div>
                        <div class="teacher-uid">${s.user_id}</div>
                        <div class="teacher-uid">${s.course || 'Course not set'}</div>
                        <div class="teacher-uid">${s.department || 'Department not set'}</div>
                        <div class="teacher-email">${s.email || 'No email'}</div>
                    </div>
                </div>
                <div class="teacher-card-right">
                    <span class="status-badge ${statusClass}">${statusLabel}</span>
                    ${reasonBadge}
                    <div class="card-actions">
                        ${actionBtns}
                        <button class="action-btn" onclick="setStudentDepartment(${s.id})"><i class="fa-solid fa-building"></i> Department</button>
                        <button class="action-btn" onclick="openResetPw(${s.id})">
                            <i class="fa-solid fa-key"></i> Reset PW
                        </button>
                    </div>
                </div>
            </div>`;
    }

    window.openDeactivateStudent = function(id) {
        document.getElementById('deactivateStudentId').value = id;
        deactivateStudentError.classList.remove('visible');
        deactivateStudentForm.reset();
        openModal(deactivateStudentModal);
    };

    window.toggleStudent = async function(id, status, reason = '') {
        const fd = new FormData();
        fd.append('action', 'toggle_status');
        fd.append('id', id);
        fd.append('status', status);
        fd.append('reason', reason);
        const res  = await fetch('auth/manage_students.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) loadStudents();
        else alert(data.message);
    };

    window.setStudentDepartment = async function(id) {
        const department = prompt('Enter this student’s department. Leave blank to clear it:');
        if (department === null) return;
        const fd = new FormData();
        fd.append('action', 'set_department');
        fd.append('id', id);
        fd.append('department', department.trim());
        try {
            const response = await fetch('auth/manage_students.php', { method: 'POST', body: fd });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not update department.');
            loadStudents();
        } catch (error) { alert(error.message); }
    };

    window.setTeacherDepartment = async function(id) {
        const department = prompt('Enter this teacher/staff member’s department. Leave blank to clear it:');
        if (department === null) return;
        const fd = new FormData();
        fd.append('action', 'set_department');
        fd.append('id', id);
        fd.append('department', department.trim());
        try {
            const response = await fetch('auth/manage_teachers.php', { method: 'POST', body: fd });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not update department.');
            loadTeachers();
        } catch (error) { alert(error.message); }
    };

    deactivateStudentClose.addEventListener('click', () => closeModal(deactivateStudentModal));
    deactivateStudentModal.addEventListener('click', e => { if (e.target === deactivateStudentModal) closeModal(deactivateStudentModal); });

    deactivateStudentForm.addEventListener('submit', async e => {
        e.preventDefault();
        const id     = document.getElementById('deactivateStudentId').value;
        const reason = document.getElementById('deactivateReason').value;
        if (!reason) { deactivateStudentError.textContent = 'Please select a reason.'; deactivateStudentError.classList.add('visible'); return; }
        deactivateStudentSubmit.disabled = true;
        await toggleStudent(id, 'deactivated', reason);
        closeModal(deactivateStudentModal);
        deactivateStudentSubmit.disabled = false;
    });

    // ── Add Student ──
    addStudentClose.addEventListener('click', () => closeModal(addStudentModal));
    addStudentModal.addEventListener('click', e => { if (e.target === addStudentModal) closeModal(addStudentModal); });

    addStudentForm.addEventListener('submit', async e => {
        e.preventDefault();
        addStudentError.classList.remove('visible');
        addStudentSuccess.classList.remove('visible');
        addStudentSubmit.disabled = true;
        addStudentSubmit.querySelector('span').textContent = 'Creating...';
        const fd = new FormData(addStudentForm);
        fd.append('action', 'add');
        try {
            const res  = await fetch('auth/manage_students.php', { method: 'POST', body: fd });
            const data = await readUploadResponse(res);
            if (data.success) {
                addStudentSuccess.textContent = data.message;
                addStudentSuccess.classList.add('visible');
                addStudentForm.reset();
                loadStudents();
            } else {
                addStudentError.textContent = data.message;
                addStudentError.classList.add('visible');
            }
        } catch (error) {
            addStudentError.textContent = error.message || 'Something went wrong.';
            addStudentError.classList.add('visible');
        } finally {
            addStudentSubmit.disabled = false;
            addStudentSubmit.querySelector('span').textContent = 'Create Account';
        }
    });

    // ── Student CSV ──
    studentCsvClose.addEventListener('click', () => closeModal(studentCsvModal));
    studentCsvModal.addEventListener('click', e => { if (e.target === studentCsvModal) closeModal(studentCsvModal); });

    studentCsvFile.addEventListener('change', () => {
        if (studentCsvFile.files.length > 0) { studentCsvFileLabel.textContent = studentCsvFile.files[0].name; studentCsvFileWrap.classList.add('has-file'); }
    });

    studentCsvForm.addEventListener('submit', async e => {
        e.preventDefault();
        studentCsvError.classList.remove('visible');
        studentCsvSuccess.classList.remove('visible');
        studentCsvPreview.innerHTML = '';
        if (!studentCsvFile.files.length) { studentCsvError.textContent = 'Please select a CSV file.'; studentCsvError.classList.add('visible'); return; }
        studentCsvSubmit.disabled = true;
        studentCsvSubmit.querySelector('span').textContent = 'Reading...';
        const fd = new FormData();
        fd.append('action', 'csv');
        fd.append('csv_file', studentCsvFile.files[0]);
        try {
            const res  = await fetch('auth/manage_students.php', { method: 'POST', body: fd });
            const data = await readUploadResponse(res);
            if (!data.success) { studentCsvError.textContent = data.message; studentCsvError.classList.add('visible'); return; }
            if (!data.preview.length) { studentCsvError.textContent = 'No valid rows found.'; studentCsvError.classList.add('visible'); return; }
            studentCsvPreview.innerHTML = buildCsvPreviewHtml(data.preview, 'student');
            document.getElementById('confirmCsvBtn').addEventListener('click', async () => {
                try {
                    await confirmCsv('auth/manage_students.php', data.preview, studentCsvSuccess, studentCsvError);
                    loadStudents();
                } catch (error) {
                    studentCsvError.textContent = error.message || 'Could not create accounts.';
                    studentCsvError.classList.add('visible');
                }
            });
        } catch (error) { studentCsvError.textContent = error.message || 'Something went wrong.'; studentCsvError.classList.add('visible'); }
        finally { studentCsvSubmit.disabled = false; studentCsvSubmit.querySelector('span').textContent = 'Preview Accounts'; }
    });

    // ── Shared CSV helpers ──
    function buildCsvPreviewHtml(preview, type) {
        const includesCourse = type === 'student';
        const rows = preview.map(r => `
            <tr>
                <td>${r.full_name}</td>
                <td>${r.user_id}</td>
                <td>${r.email || '—'}</td>
                ${includesCourse ? `<td>${r.course || '—'}</td>` : ''}
                <td>${r.department || '—'}</td>
            </tr>`).join('');
        return `
            <table class="csv-preview-table">
                <thead><tr><th>Full Name</th><th>User ID</th><th>Email</th>${includesCourse ? '<th>Course</th>' : ''}<th>Department</th></tr></thead>
                <tbody>${rows}</tbody>
            </table>
            <button class="confirm-csv-btn" id="confirmCsvBtn">
                <i class="fa-solid fa-check"></i> Confirm & Create ${preview.length} ${type}(s)
            </button>`;
    }

    async function confirmCsv(endpoint, preview, successEl, errorEl) {
        const fd = new FormData();
        fd.append('action', 'csv_confirm');
        fd.append('accounts', JSON.stringify(preview));
        const res  = await fetch(endpoint, { method: 'POST', body: fd });
        const data = await readUploadResponse(res);
        if (data.success) { successEl.textContent = data.message; successEl.classList.add('visible'); }
        else { errorEl.textContent = data.message; errorEl.classList.add('visible'); }
    }

    // ── Reset Password ──
    window.openResetPw = function(id) {
        document.getElementById('resetPwTeacherId').value = id;
        resetPwForm.reset();
        resetPwError.classList.remove('visible');
        resetPwSuccess.classList.remove('visible');
        openModal(resetPwModal);
    };

    resetPwClose.addEventListener('click', () => closeModal(resetPwModal));
    resetPwModal.addEventListener('click', e => { if (e.target === resetPwModal) closeModal(resetPwModal); });

    resetPwForm.addEventListener('submit', async e => {
        e.preventDefault();
        resetPwError.classList.remove('visible');
        resetPwSuccess.classList.remove('visible');
        resetPwSubmit.disabled = true;
        resetPwSubmit.querySelector('span').textContent = 'Resetting...';
        const fd = new FormData();
        fd.append('action', 'reset_password');
        fd.append('id', document.getElementById('resetPwTeacherId').value);
        fd.append('new_password', resetPwInput.value);
        try {
            const res  = await fetch('auth/manage_teachers.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) { resetPwSuccess.textContent = data.message; resetPwSuccess.classList.add('visible'); resetPwForm.reset(); }
            else { resetPwError.textContent = data.message; resetPwError.classList.add('visible'); }
        } catch { resetPwError.textContent = 'Something went wrong.'; resetPwError.classList.add('visible'); }
        finally { resetPwSubmit.disabled = false; resetPwSubmit.querySelector('span').textContent = 'Reset Password'; }
    });

    // ── Schedule ──
    let loadingSchedule = false;
    async function loadSchedule(quiet = false) {
        if (loadingSchedule) return;
        loadingSchedule = true;
        if (!quiet) tabContent.innerHTML = loadingHtml();
        const requestMonth = calMonth;
        const requestYear = calYear;
        const requestSearch = calSearch;
        let url = `auth/get_schedule_reservations.php?month=${calMonth}&year=${calYear}`;
        if (calSearch) url += `&search=${encodeURIComponent(calSearch)}`;
        try {
            const res  = await fetch(url, { cache: 'no-store' });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Could not load the schedule.');
            if (activeTab !== 'schedule' || calMonth !== requestMonth || calYear !== requestYear || calSearch !== requestSearch) return;
            if (!quiet || JSON.stringify(calData) !== JSON.stringify(data.data) || !tabContent.querySelector('.schedule-toolbar')) {
                calData = data.data;
                renderCalendar();
            }
        } catch (error) {
            if (!quiet) tabContent.innerHTML = errorHtml();
            else console.error('Unable to refresh admin schedule:', error);
        } finally {
            loadingSchedule = false;
        }
    }

    function renderCalendar() {
        const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        const dayNames   = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
        const firstDay   = CampusTime.calendarDate(calYear, calMonth - 1, 1).getUTCDay();
        const daysInMonth = CampusTime.calendarDate(calYear, calMonth, 0).getUTCDate();
        const today      = CampusTime.todayParts();

        const eventsByDay = {};
        calData.forEach(r => {
            const day = parseInt(r.date_of_use.split('-')[2]);
            if (!eventsByDay[day]) eventsByDay[day] = [];
            eventsByDay[day].push(r);
        });

        let dayCells = '';
        for (let i = 0; i < firstDay; i++) dayCells += `<div class="cal-day other-month"></div>`;

        for (let d = 1; d <= daysInMonth; d++) {
            const events   = eventsByDay[d] || [];
            const isToday  = d === today.day && calMonth === today.month && calYear === today.year;
            const hasEvents = events.length > 0;
            const pills    = events.slice(0, 2).map(e => `<span class="cal-event-pill">${e.venue_name}</span>`).join('');
            const more     = events.length > 2 ? `<span class="cal-event-pill">+${events.length - 2} more</span>` : '';
            dayCells += `
                <div class="cal-day ${isToday ? 'today' : ''} ${hasEvents ? 'has-events' : ''}"
                     onclick="${hasEvents ? `openDayModal(${d})` : ''}">
                    <div class="cal-day-num">${d}</div>
                    ${pills}${more}
                </div>`;
        }

        tabContent.innerHTML = `
            <div class="schedule-toolbar">
                <div class="cal-nav">
                    <button class="cal-nav-btn" id="calPrev"><i class="fa-solid fa-chevron-left"></i></button>
                    <span class="cal-month-label">${monthNames[calMonth - 1]} ${calYear}</span>
                    <button class="cal-nav-btn" id="calNext"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
                <div class="cal-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Search teacher, venue, event..." id="calSearchInput" value="${calSearch}">
                </div>
            </div>
            <div class="calendar-grid">
                <div class="cal-header-row">${dayNames.map(d => `<div class="cal-header-cell">${d}</div>`).join('')}</div>
                <div class="cal-body">${dayCells}</div>
            </div>`;

        document.getElementById('calPrev').addEventListener('click', () => {
            calMonth--; if (calMonth < 1) { calMonth = 12; calYear--; } loadSchedule();
        });
        document.getElementById('calNext').addEventListener('click', () => {
            calMonth++; if (calMonth > 12) { calMonth = 1; calYear++; } loadSchedule();
        });

        let searchTimer;
        document.getElementById('calSearchInput').addEventListener('input', e => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => { calSearch = e.target.value.trim(); loadSchedule(); }, 400);
        });
    }

    window.openDayModal = function(day) {
        const events = calData.filter(r => parseInt(r.date_of_use.split('-')[2]) === day);
        const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        dayModalTitle.textContent = `${monthNames[calMonth - 1]} ${day}, ${calYear}`;
        dayModalContent.innerHTML = events.map(r => `
            <div class="day-reservation-item">
                <div class="day-res-venue">${r.venue_name}</div>
                <div class="day-res-event">${r.event_name}</div>
                <div class="day-res-meta">
                    <span><i class="fa-solid fa-chalkboard-user"></i> ${r.teacher_name}</span>
                    <span><i class="fa-solid fa-clock"></i> ${formatTime(r.time_start)} — ${formatTime(r.time_end)}</span>
                </div>
                <button class="action-btn calendar-attendance-btn" data-calendar-roster="${Number(r.id)}"><i class="fa-solid fa-users"></i> View attendees</button>
                <div class="hosted-event-roster" id="calendar-roster-${Number(r.id)}" hidden></div>
            </div>`).join('');
        dayModalContent.querySelectorAll('[data-calendar-roster]').forEach(button => button.addEventListener('click', () => {
            const roster = dayModalContent.querySelector(`#calendar-roster-${button.dataset.calendarRoster}`);
            roster.hidden = !roster.hidden;
            if (!roster.hidden) EventTools.showRoster(button.dataset.calendarRoster, roster);
        }));
        openModal(dayModal);
    };

    dayClose.addEventListener('click', () => closeModal(dayModal));
    dayModal.addEventListener('click', e => { if (e.target === dayModal) closeModal(dayModal); });

    // ── Feedback ──
    async function loadFeedback() {
        tabContent.innerHTML = loadingHtml();
        let url = `auth/get_feedback.php?`;
        if (dateFrom) url += `date_from=${dateFrom}&`;
        if (dateTo)   url += `date_to=${dateTo}`;
        try {
            const res  = await fetch(url);
            const data = await res.json();
            if (!data.success || data.data.length === 0) { tabContent.innerHTML = emptyHtml('No feedback yet.'); return; }
            tabContent.innerHTML = data.data.map(f => `
                <div class="feedback-card">
                    <div class="feedback-meta">
                        <span class="feedback-sender">
                            <i class="fa-solid fa-user"></i> ${f.name || 'Anonymous'}
                            ${f.email ? `<span style="color:#4a6a8a;font-weight:400;">— ${f.email}</span>` : ''}
                        </span>
                        <span class="feedback-date">${formatDateTime(f.created_at)}</span>
                    </div>
                    <p class="feedback-message">${f.message}</p>
                </div>`).join('');
        } catch { tabContent.innerHTML = errorHtml(); }
    }

    // ── Chatbot ──
    const setChatbotOpen = isOpen => {
        chatbotPanel.classList.toggle('active', isOpen);
        chatbotPanel.setAttribute('aria-hidden', String(!isOpen));
        chatbotToggle.setAttribute('aria-expanded', String(isOpen));
        chatbotToggle.setAttribute('aria-label', isOpen ? 'Minimize Campus Assistant' : 'Click here to open chat for assistance');
        chatbotToggle.title = isOpen ? 'Minimize Campus Assistant' : 'Click here to open chat for assistance';
        chatbotToggle.querySelector('.chatbot-fab-label').textContent = isOpen
            ? 'Minimize chat'
            : 'Click here to open chat for assistance';
    };

    setChatbotOpen(false);
    chatbotToggle.addEventListener('click', () => setChatbotOpen(!chatbotPanel.classList.contains('active')));
    chatbotClose.addEventListener('click', () => {
        setChatbotOpen(false);
        chatbotToggle.focus();
    });

    const chatHeader = document.querySelector('.chatbot-header');
    let isDragging = false, dragOffsetX = 0, dragOffsetY = 0;
    chatHeader.style.cursor = 'grab';

    chatHeader.addEventListener('mousedown', e => {
        isDragging  = true;
        dragOffsetX = e.clientX - chatbotPanel.getBoundingClientRect().left;
        dragOffsetY = e.clientY - chatbotPanel.getBoundingClientRect().top;
        chatHeader.style.cursor = 'grabbing';
        e.preventDefault();
    });

    document.addEventListener('mousemove', e => {
        if (!isDragging) return;
        const x = Math.max(0, Math.min(e.clientX - dragOffsetX, window.innerWidth  - chatbotPanel.offsetWidth));
        const y = Math.max(0, Math.min(e.clientY - dragOffsetY, window.innerHeight - chatbotPanel.offsetHeight));
        chatbotPanel.style.right  = 'auto';
        chatbotPanel.style.bottom = 'auto';
        chatbotPanel.style.left   = `${x}px`;
        chatbotPanel.style.top    = `${y}px`;
    });

    document.addEventListener('mouseup', () => { isDragging = false; chatHeader.style.cursor = 'grab'; });

    function appendMsg(text, sender) {
        const div = document.createElement('div');
        div.className = `chat-msg ${sender}`;
        div.innerHTML = `<div class="chat-bubble">${text}</div>`;
        chatbotMsgs.appendChild(div);
        chatbotMsgs.scrollTop = chatbotMsgs.scrollHeight;
        return div;
    }

    async function sendChatMessage() {
        const text = chatbotInput.value.trim();
        if (!text) return;
        chatbotInput.value = '';
        appendMsg(text, 'user');

        const loadingMsg = appendMsg('<i class="fa-solid fa-spinner fa-spin"></i>', 'bot');

        try {
            const fd = new FormData();
            fd.append('message', text);
            const res  = await fetch('auth/chatbot_handler.php', { method: 'POST', body: fd });
            const data = await res.json();
            loadingMsg.querySelector('.chat-bubble').innerHTML = data.success
                ? data.reply
                : "Sorry, I couldn't process that. Please try again.";
        } catch {
            loadingMsg.querySelector('.chat-bubble').innerHTML = "Something went wrong. Please try again.";
        }
    }

    chatbotSend.addEventListener('click', sendChatMessage);
    chatbotInput.addEventListener('keydown', e => { if (e.key === 'Enter') sendChatMessage(); });

    // ── Init ──
    loadBadges();
    if (window.location.hash === '#student-proposals') {
        document.getElementById('adminStudentProposalTab').click();
    } else {
        loadContent();
    }
    const refreshActiveView = () => {
        if (document.hidden) return;
        if (activeTab === 'schedule') loadSchedule(true);
        else if (activeTab === 'dashboard') loadDashboardStats(true);
        else if (['pending', 'approved', 'rejected'].includes(activeTab)) loadReservations(true);
        else if (activeTab === 'student-proposals') loadStudentProposals(true);
        else if (activeTab === 'events') EventTools.renderEvents(tabContent);
        loadBadges();
    };
    window.setInterval(() => {
        if (document.hidden) return;
        loadBadges();
        if (activeTab === 'student-proposals') loadStudentProposals(true);
    }, 5000);
    document.addEventListener('campus:realtime-update', refreshActiveView);
    document.addEventListener('campus:realtime-connected', refreshActiveView);
    document.addEventListener('visibilitychange', refreshActiveView);
});