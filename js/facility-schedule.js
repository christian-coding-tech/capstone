(() => {
    const panel = document.getElementById('facilityScheduleInfo');
    const title = document.getElementById('facilityScheduleTitle');
    const list = document.getElementById('facilityScheduleList');
    if (!panel || !title || !list) return;

    let activeRequest = 0;
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[character]));
    const timeLabel = value => {
        const [hour, minute] = String(value || '').split(':');
        return `${Number(hour) % 12 || 12}:${minute || '00'} ${Number(hour) >= 12 ? 'PM' : 'AM'}`;
    };

    async function showSchedule(facility) {
        const requestId = ++activeRequest;
        if (!facility) {
            panel.hidden = true;
            return;
        }

        title.textContent = `${facility} schedule`;
        panel.hidden = false;
        list.textContent = 'Loading schedule…';
        try {
            const response = await fetch(`auth/facility_schedule.php?facility=${encodeURIComponent(facility)}`, { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load this facility schedule.');
            if (requestId !== activeRequest) return;
            list.innerHTML = data.data.length
                ? data.data.map(item => `<article class="facility-schedule-info-item">
                    <span class="facility-schedule-info-day">${escapeHtml(item.day_of_week)}</span>
                    <div><strong>${escapeHtml(item.title)}</strong><span>${escapeHtml(timeLabel(item.time_start))} – ${escapeHtml(timeLabel(item.time_end))}</span>${item.details ? `<p>${escapeHtml(item.details)}</p>` : ''}</div>
                </article>`).join('')
                : '<p class="facility-schedule-info-empty">No schedule has been published for this facility yet.</p>';
        } catch (error) {
            if (requestId !== activeRequest) return;
            console.error('Unable to load facility schedule:', error);
            list.textContent = 'Facility schedule information is temporarily unavailable.';
        }
    }

    window.addEventListener('campus:facility-selected', event => {
        const facility = String(event.detail?.facilityName || '').trim();
        showSchedule(facility);
    });
})();
