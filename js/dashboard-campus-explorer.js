document.addEventListener('DOMContentLoaded', () => {
    const launcher = document.getElementById('dashboardCampusOpen');
    const modal = document.getElementById('dashboardCampusModal');
    const closeButton = document.getElementById('dashboardCampusClose');
    const monthLabel = document.getElementById('dashboardCampusMonth');
    const eventList = document.getElementById('dashboardCampusEventList');
    const eventDetail = document.getElementById('dashboardCampusEventDetail');
    const modelStatus = document.getElementById('modelNavigationStatus');
    if (!launcher || !modal || !closeButton || !monthLabel || !eventList || !eventDetail || !modelStatus) return;

    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const currentDate = CampusTime.todayParts();
    let shownYear = currentDate.year;
    let shownMonth = currentDate.month - 1;
    let events = [];
    let selectedEvent = null;
    let selectedFacility = '';
    let requestId = 0;
    let hasLoadedMonth = false;
    const normalizeLocation = value => String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    const eventRoom = event => {
        const match = String(event.event_name || '').match(/[—-]\s*(?:(?:class)?room\s*)?#?\s*(\d{3})\s*$/i);
        return match ? `Room ${match[1]}` : '';
    };
    const eventLocation = event => eventRoom(event) || event.venue_name || '';
    const formatDate = value => CampusTime.formatDate(value, {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    });
    const formatTime = value => {
        const [hour, minute] = String(value || '').split(':');
        return `${Number(hour) % 12 || 12}:${minute || '00'} ${Number(hour) >= 12 ? 'PM' : 'AM'}`;
    };

    function renderDetail(event = null, locationMessage = '') {
        eventDetail.replaceChildren();
        if (event) {
            const title = document.createElement('strong');
            title.textContent = event.event_name;
            const venue = document.createElement('p');
            venue.textContent = `${event.venue_name} · ${formatDate(event.date_of_use)} · ${formatTime(event.time_start)}–${formatTime(event.time_end)}`;
            eventDetail.append(title, venue);
            if (event.post_url) {
                const postLink = document.createElement('a');
                postLink.href = event.post_url;
                postLink.textContent = 'Open event post';
                eventDetail.appendChild(postLink);
            }
            if (locationMessage) {
                const note = document.createElement('p');
                note.textContent = locationMessage;
                eventDetail.appendChild(note);
            }
            return;
        }

        const title = document.createElement('strong');
        title.textContent = selectedFacility ? `Events at ${selectedFacility}` : 'Choose an event';
        const detail = document.createElement('p');
        detail.textContent = selectedFacility
            ? locationMessage || 'Select a scheduled event from the list to view its details.'
            : 'Select an event or a room marker to see its schedule and location.';
        eventDetail.append(title, detail);
    }

    function renderEvents() {
        eventList.replaceChildren();
        const visibleEvents = selectedFacility
            ? events.filter(event => normalizeLocation(eventLocation(event)) === normalizeLocation(selectedFacility))
            : events;

        if (!visibleEvents.length) {
            const empty = document.createElement('p');
            empty.textContent = selectedFacility
                ? `No approved events at ${selectedFacility} this month.`
                : 'No approved events this month.';
            eventList.appendChild(empty);
            renderDetail(null, selectedFacility ? 'Try another room marker or month.' : '');
            return;
        }

        visibleEvents.forEach(event => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `dashboard-campus-event${selectedEvent === event ? ' is-selected' : ''}`;
            const title = document.createElement('strong');
            title.textContent = event.event_name;
            const location = document.createElement('span');
            location.textContent = `${eventLocation(event)} · ${formatDate(event.date_of_use)} · ${formatTime(event.time_start)}`;
            button.append(title, location);
            button.addEventListener('click', () => selectEvent(event));
            eventList.appendChild(button);
        });
        if (!selectedEvent) renderDetail();
    }

    function selectEvent(event) {
        const location = eventLocation(event);
        let locationMessage = '';
        if (window.CampusModelViewer) {
            const shown = window.CampusModelViewer.showRoom(location);
            if (!shown) {
                window.CampusModelViewer.showCampus();
                selectedFacility = location;
                locationMessage = `This venue does not have a precise 3D location mapped yet; showing the campus overview.`;
                modelStatus.textContent = `No exact 3D location is mapped for ${location}. Showing the campus overview.`;
            } else {
                selectedFacility = location;
                const hasPreciseLocation = typeof window.CampusModelViewer.hasPreciseLocation !== 'function'
                    || window.CampusModelViewer.hasPreciseLocation(location);
                if (hasPreciseLocation) {
                    modelStatus.textContent = `Showing ${location} in the campus model.`;
                } else {
                    locationMessage = `Showing the mapped floor for ${location}; this venue does not have a precise 3D marker yet.`;
                    modelStatus.textContent = locationMessage;
                }
            }
        } else {
            locationMessage = 'The 3D campus model is unavailable. Please try again.';
            modelStatus.textContent = locationMessage;
        }
        selectedEvent = event;
        renderEvents();
        renderDetail(event, locationMessage);
    }

    async function loadEvents() {
        const currentRequestId = ++requestId;
        const month = shownMonth;
        const year = shownYear;
        monthLabel.textContent = `${monthNames[month]} ${year}`;
        eventList.textContent = 'Loading approved events…';
        try {
            const response = await fetch(`auth/public_events.php?month=${month + 1}&year=${year}`, { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load approved events.');
            if (currentRequestId !== requestId) return;
            events = Array.isArray(data.data) ? data.data : [];
            selectedEvent = null;
            selectedFacility = '';
            hasLoadedMonth = true;
            renderEvents();
        } catch (error) {
            if (currentRequestId !== requestId) return;
            eventList.textContent = error.message || 'Approved events are temporarily unavailable.';
            renderDetail();
        }
    }

    function openExplorer() {
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        launcher.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(() => {
            modal.classList.add('is-open');
            window.dispatchEvent(new Event('campus:model-open'));
        });
        if (!hasLoadedMonth) loadEvents();
        closeButton.focus();
    }

    function closeExplorer() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        launcher.setAttribute('aria-expanded', 'false');
        window.dispatchEvent(new Event('campus:model-close'));
        window.setTimeout(() => {
            if (!modal.classList.contains('is-open')) modal.hidden = true;
        }, 240);
        launcher.focus();
    }

    launcher.addEventListener('click', openExplorer);
    closeButton.addEventListener('click', closeExplorer);
    modal.addEventListener('click', event => {
        if (event.target === modal) closeExplorer();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !modal.hidden) closeExplorer();
    });

    document.getElementById('dashboardCampusPrevious').addEventListener('click', () => {
        if (shownMonth === 0) {
            shownMonth = 11;
            shownYear--;
        } else {
            shownMonth--;
        }
        loadEvents();
    });
    document.getElementById('dashboardCampusNext').addEventListener('click', () => {
        if (shownMonth === 11) {
            shownMonth = 0;
            shownYear++;
        } else {
            shownMonth++;
        }
        loadEvents();
    });
    window.addEventListener('campus:facility-selected', event => {
        if (modal.hidden) return;
        selectedFacility = String(event.detail?.facilityName || '').trim();
        selectedEvent = null;
        renderEvents();
    });
    document.addEventListener('campus:realtime-update', () => {
        if (!modal.hidden) loadEvents();
    });
});
