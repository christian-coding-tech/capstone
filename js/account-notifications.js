document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('accountNotifications');
    if (!root) return;

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
    let isOpen = false;
    let lastData = { unread: 0, data: [] };
    let refreshing = false;
    let hasLoaded = false;

    root.innerHTML = `<button type="button" class="notification-bell" aria-label="Open notifications" aria-expanded="false">
        <i class="fa-regular fa-bell"></i><span class="notification-count" hidden></span>
    </button><section class="notification-popover" hidden aria-label="Notifications">
        <div class="notification-popover-heading"><div><strong>Notifications</strong><span class="notification-subtitle">Updates for your account</span></div><button type="button" class="notification-refresh" aria-label="Refresh notifications"><i class="fa-solid fa-rotate"></i></button></div>
        <div class="notification-list" aria-live="polite"><div class="notification-loading">Loading notifications…</div></div>
    </section>`;

    const bell = root.querySelector('.notification-bell');
    const count = root.querySelector('.notification-count');
    const popover = root.querySelector('.notification-popover');
    const list = root.querySelector('.notification-list');

    function render(data) {
        lastData = data;
        count.hidden = !data.unread;
        count.textContent = data.unread > 99 ? '99+' : data.unread;
        if (!data.data.length) {
            list.innerHTML = '<div class="notification-empty"><i class="fa-regular fa-bell"></i><span>No new notifications.</span></div>';
            return;
        }
        list.innerHTML = data.data.map(item => `<a class="notification-item ${item.is_read ? '' : 'is-unread'}" href="${escapeHtml(item.href)}">
            <span class="notification-item-icon"><i class="fa-solid ${item.kind === 'event' ? 'fa-calendar-check' : 'fa-file-signature'}"></i></span>
            <span class="notification-item-copy"><strong>${escapeHtml(item.title)}</strong><span>${escapeHtml(item.detail)}</span><small>${escapeHtml(new Date(item.created_at.replace(' ', 'T')).toLocaleString('en-PH'))}</small></span>
            ${item.is_read ? '' : '<i class="notification-unread-dot" aria-label="Unread"></i>'}
        </a>`).join('');
    }

    async function refresh(quiet = false) {
        if (refreshing) return;
        refreshing = true;
        try {
            const response = await fetch('auth/event_notifications.php', { cache: 'no-store', headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load notifications.');
            if (!hasLoaded || JSON.stringify(lastData) !== JSON.stringify(data)) {
                lastData = data;
                hasLoaded = true;
                render(data);
            }
        } catch (error) {
            if (!quiet) list.innerHTML = `<div class="notification-empty"><i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(error.message)}</span></div>`;
            else console.error('Unable to refresh notifications:', error);
        } finally {
            refreshing = false;
        }
    }

    async function markRead() {
        if (!lastData.unread) return;
        const form = new FormData();
        form.append('action', 'read');
        try {
            const response = await fetch('auth/event_notifications.php', { method: 'POST', body: form, headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (response.ok && data.success) {
                lastData.data.forEach(item => { item.is_read = 1; });
                lastData.unread = 0;
                render(lastData);
            }
        } catch {}
    }

    bell.addEventListener('click', async () => {
        isOpen = !isOpen;
        bell.setAttribute('aria-expanded', String(isOpen));
        popover.hidden = !isOpen;
        if (!isOpen) return;
        await refresh();
        await markRead();
    });
    root.querySelector('.notification-refresh').addEventListener('click', refresh);
    document.addEventListener('click', event => {
        if (isOpen && !root.contains(event.target)) {
            isOpen = false;
            popover.hidden = true;
            bell.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && isOpen) {
            isOpen = false;
            popover.hidden = true;
            bell.setAttribute('aria-expanded', 'false');
            bell.focus();
        }
    });

    refresh();
    window.setInterval(() => {
        if (!document.hidden && (!window.CampusRealtime || !window.CampusRealtime.connected)) refresh(true);
    }, 10000);
    document.addEventListener('campus:realtime-update', () => refresh(true));
    document.addEventListener('campus:realtime-connected', () => refresh(true));
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh(true);
    });
});
