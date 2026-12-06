document.addEventListener('DOMContentLoaded', () => {
    const list = document.getElementById('studentProposalsList');
    const modal = document.getElementById('studentProposalModal');
    const form = document.getElementById('studentProposalForm');
    const error = document.getElementById('studentProposalError');
    const submit = document.getElementById('studentProposalSubmit');
    const reviewerSelect = document.getElementById('studentReviewer');
    const venueSelect = document.getElementById('studentProposalVenue');
    const openButton = document.getElementById('openStudentProposal');
    if (!list || !modal || !form) return;
    openButton.disabled = true;

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
    const dateLabel = value => new Date(`${value}T00:00:00`).toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' });
    const timeLabel = value => {
        const [hour, minute] = value.split(':');
        return `${Number(hour) % 12 || 12}:${minute} ${Number(hour) >= 12 ? 'PM' : 'AM'}`;
    };
    const statuses = {
        pending_review: 'Awaiting teacher review',
        submitted_admin: 'Sent to administrator',
        escalated: 'Escalated to administrator',
        approved: 'Approved — reservation confirmed',
        rejected: 'Rejected'
    };
    let loadingProposals = false;
    let proposalRefreshQueued = false;
    let lastProposalData = null;

    async function readJson(response) {
        const body = await response.text();
        try {
            return JSON.parse(body);
        } catch {
            throw new Error(`The proposal service returned an invalid response (HTTP ${response.status}). Check the database migration and server error log.`);
        }
    }

    function render(proposals) {
        if (!proposals.length) {
            list.innerHTML = '<div class="empty-state"><i class="fa-solid fa-inbox"></i><span>Your submitted room proposals will appear here.</span></div>';
            return;
        }
        list.innerHTML = proposals.map(proposal => {
            const reason = proposal.reviewer_reason || proposal.resolution_reason || proposal.escalation_reason;
            const pdf = proposal.proposal_pdf
                ? `<a class="proposal-file-link" href="uploads/proposals/${encodeURIComponent(proposal.proposal_pdf)}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf"></i> View proposal PDF</a>`
                : '';
            return `<article class="request-card student-proposal-card">
                <div class="card-left">
                    <div class="card-venue">${escapeHtml(proposal.event_name)}</div>
                    <div class="card-event">${escapeHtml(proposal.venue_name)} · Reviewer: ${escapeHtml(proposal.reviewer_name)} (${escapeHtml(proposal.reviewer_type.replace('_', ' '))})</div>
                    <div class="card-meta">
                        <span><i class="fa-solid fa-calendar"></i> ${escapeHtml(dateLabel(proposal.date_of_use))}</span>
                        <span><i class="fa-solid fa-clock"></i> ${escapeHtml(timeLabel(proposal.time_start))} – ${escapeHtml(timeLabel(proposal.time_end))}</span>
                    </div>
                    ${proposal.status === 'pending_review' ? `<p class="proposal-deadline">Teacher review due by ${escapeHtml(new Date(proposal.deadline_at.replace(' ', 'T')).toLocaleString('en-PH'))}</p>` : ''}
                    ${reason ? `<p class="proposal-reason"><strong>Update:</strong> ${escapeHtml(reason)}</p>` : ''}
                    ${pdf}
                </div>
                <div class="card-right"><span class="status-pill proposal-status" data-status="${escapeHtml(proposal.status)}">${escapeHtml(statuses[proposal.status] || proposal.status)}</span></div>
            </article>`;
        }).join('');
    }

    async function loadProposals(quiet = false) {
        if (loadingProposals) {
            proposalRefreshQueued = true;
            return;
        }
        loadingProposals = true;
        try {
            const response = await fetch('auth/student_proposals.php?action=list', { cache: 'no-store' });
            const data = await readJson(response);
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load proposals.');
            const serializedData = JSON.stringify(data.data);
            if (serializedData !== lastProposalData) {
                lastProposalData = serializedData;
                render(data.data);
            }
        } catch (loadError) {
            if (!quiet) list.innerHTML = `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(loadError.message)}</span></div>`;
            else console.error('Unable to refresh student proposals:', loadError);
        } finally {
            loadingProposals = false;
            if (proposalRefreshQueued) {
                proposalRefreshQueued = false;
                loadProposals(true);
            }
        }
    }

    async function loadDirectory() {
        const response = await fetch('auth/student_proposals.php?action=directory');
        const data = await readJson(response);
        if (!response.ok || !data.success) throw new Error(data.message || 'Could not load teachers and venues.');
        data.teachers.forEach(teacher => {
            const option = document.createElement('option');
            option.value = teacher.id;
            option.textContent = teacher.department ? `${teacher.full_name} — ${teacher.department}` : teacher.full_name;
            reviewerSelect.appendChild(option);
        });
        data.venues.forEach(venue => {
            const option = document.createElement('option');
            option.value = venue.id;
            option.textContent = venue.name;
            venueSelect.appendChild(option);
        });
        if (!data.teachers.length || !data.venues.length) {
            throw new Error('Add an active teacher and venue before submitting a proposal.');
        }
        openButton.disabled = false;
    }

    function openModal() {
        form.reset();
        error.classList.remove('visible');
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }
    function closeModal() {
        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    openButton.addEventListener('click', openModal);
    document.getElementById('studentProposalClose').addEventListener('click', closeModal);
    modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.classList.contains('active')) closeModal();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        error.classList.remove('visible');
        submit.disabled = true;
        submit.querySelector('span').textContent = 'Submitting…';
        const formData = new FormData(form);
        formData.append('action', 'submit');
        try {
            const response = await fetch('auth/student_proposals.php', { method: 'POST', body: formData });
            const data = await readJson(response);
            if (!response.ok || !data.success) throw new Error(data.message || 'The proposal could not be submitted.');
            closeModal();
            lastProposalData = null;
            await loadProposals(true);
        } catch (submitError) {
            error.textContent = submitError.message;
            error.classList.add('visible');
        } finally {
            submit.disabled = false;
            submit.querySelector('span').textContent = 'Submit proposal';
        }
    });

    loadDirectory().catch(loadError => {
        list.innerHTML = `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(loadError.message)}</span></div>`;
    });
    loadProposals();
    document.addEventListener('campus:realtime-update', () => loadProposals(true));
    document.addEventListener('campus:realtime-connected', () => loadProposals(true));
    window.setInterval(() => {
        if (!document.hidden) loadProposals(true);
    }, 5000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) loadProposals(true);
    });
});
