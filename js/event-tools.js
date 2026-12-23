(() => {
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
    const dateLabel = value => CampusTime.formatDate(value, { year: 'numeric', month: 'short', day: 'numeric' });
    const timeLabel = value => {
        const [hour, minute] = value.split(':');
        return `${Number(hour) % 12 || 12}:${minute} ${Number(hour) >= 12 ? 'PM' : 'AM'}`;
    };

    async function showRoster(eventId, host) {
        host.innerHTML = '<div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i><span>Loading attendance roster…</span></div>';
        try {
            const response = await fetch(`auth/event_attendees.php?event_id=${encodeURIComponent(eventId)}`);
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load attendees.');
            const counts = { attended: 0, registered: 0, absent: 0, unavailable: 0, late: 0, checkedOut: 0 };
            data.data.forEach(person => counts[person.attendance_status] = (counts[person.attendance_status] || 0) + 1);
            data.data.forEach(person => {
                if (person.is_late) counts.late++;
                if (person.checked_out_at) counts.checkedOut++;
            });
            const formatTimestamp = value => CampusTime.formatDateTime(value);
            host.innerHTML = `<section class="attendance-roster">
                <div class="attendance-summary">
                    <span><strong>${counts.attended}</strong> attended</span>
                    <span><strong>${counts.registered}</strong> not checked in</span>
                    <span><strong>${counts.absent}</strong> absent</span>
                    <span><strong>${counts.unavailable}</strong> unable to attend</span>
                    <span><strong>${counts.late}</strong> late arrivals</span>
                    <span><strong>${counts.checkedOut}</strong> checked out</span>
                </div>
                ${data.data.length ? `<div class="attendance-table-wrap"><table class="attendance-table"><thead><tr><th>Student</th><th>Course · Department</th><th>Attendance</th><th>Time in</th><th>Arrival</th><th>Late reason</th><th>Time out</th><th>Departure</th></tr></thead><tbody>${data.data.map(person => `<tr>
                    <td>${escapeHtml(person.full_name)} <small>${escapeHtml(person.school_id)}</small></td>
                    <td>${escapeHtml(person.course || '—')} · ${escapeHtml(person.department || 'Department not set')}</td>
                    <td><span class="attendance-badge attendance-${escapeHtml(person.attendance_status)}">${escapeHtml(person.attendance_status)}</span></td>
                    <td>${escapeHtml(formatTimestamp(person.checked_in_at))}</td>
                    <td>${person.checked_in_at ? `<span class="attendance-badge ${person.is_late ? 'attendance-late' : 'attendance-on-time'}">${person.is_late ? 'Late' : 'On time'}</span>` : '—'}</td>
                    <td>${person.is_late ? escapeHtml(person.late_reason || '—') : '—'}</td>
                    <td>${escapeHtml(formatTimestamp(person.checked_out_at))}</td>
                    <td>${person.checked_out_at ? `<span class="attendance-badge ${person.is_early_departure ? 'attendance-early' : 'attendance-on-time'}">${person.is_early_departure ? 'Left early' : 'On time'}</span>` : person.checked_in_at ? 'Pending' : '—'}</td>
                </tr>`).join('')}</tbody></table></div>` : '<p class="empty-attendance">No students were in the target group when this event was approved.</p>'}
            </section>`;
        } catch (error) {
            host.innerHTML = `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(error.message)}</span></div>`;
        }
    }

    function openScanner(eventId, host) {
        if (!window.Html5Qrcode) {
            alert('QR scanner could not load. Check your internet connection and reload.');
            return;
        }
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay active scanner-overlay';
        overlay.innerHTML = `<div class="modal-box scanner-box"><button type="button" class="modal-close scanner-close" aria-label="Close QR scanner"><i class="fa-solid fa-xmark"></i></button><h2 class="modal-title">Scan attendee QR</h2><p class="modal-subtitle">Scan once on arrival and again when the student leaves. Late arrivals need a reason; check-outs do not.</p><div id="eventQrReader"></div><div class="scanner-controls"><button type="button" class="action-btn scanner-next-btn" hidden><i class="fa-solid fa-qrcode"></i> Scan next attendee</button><button type="button" class="action-btn scanner-retry-btn" hidden><i class="fa-solid fa-rotate-right"></i> Retry live camera</button><button type="button" class="action-btn scanner-photo-btn" hidden><i class="fa-solid fa-camera"></i> Use camera or photo</button></div><form class="scanner-late-reason" hidden><label>Reason for late arrival<textarea name="late_reason" rows="3" maxlength="500" required></textarea></label><div class="scanner-late-reason-actions"><button type="submit" class="action-btn">Record late check-in</button><button type="button" class="action-btn scanner-late-cancel">Cancel</button></div></form><input class="scanner-photo-input" type="file" accept="image/*" capture="environment"><div class="modal-error scanner-message" role="status" aria-live="polite"></div></div>`;
        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';
        document.body.classList.add('scanner-open');
        const scanner = new Html5Qrcode('eventQrReader');
        const retryButton = overlay.querySelector('.scanner-retry-btn');
        const photoButton = overlay.querySelector('.scanner-photo-btn');
        const nextButton = overlay.querySelector('.scanner-next-btn');
        const photoInput = overlay.querySelector('.scanner-photo-input');
        const lateReasonForm = overlay.querySelector('.scanner-late-reason');
        const lateReasonField = lateReasonForm.elements.late_reason;
        const lateReasonDescription = lateReasonForm.querySelector('label');
        let stopped = false;
        let submitting = false;
        let pendingLateToken = '';
        let cameraStartPromise = null;
        let cameraRunning = false;
        const stopCamera = async () => {
            if (!cameraRunning) return;
            await scanner.stop();
            cameraRunning = false;
        };
        const close = async () => {
            if (stopped) return;
            stopped = true;
            const pendingStart = cameraStartPromise;
            overlay.remove();
            document.body.style.overflow = '';
            document.body.classList.remove('scanner-open');
            if (pendingStart) {
                try { await pendingStart; } catch {}
            }
            try {
                await stopCamera();
            } catch (error) {
                console.error('Unable to stop the event QR camera:', error);
            }
            scanner.clear();
        };
        overlay.querySelector('.scanner-close').addEventListener('click', close);
        overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
        const handleDecoded = async (decoded, lateReason = '') => {
            if (stopped || submitting) return;
            submitting = true;
            const status = overlay.querySelector('.scanner-message');
            overlay.querySelector('#eventQrReader').hidden = true;
            nextButton.hidden = true;
            try {
                if (cameraStartPromise) await cameraStartPromise;
                if (stopped) {
                    submitting = false;
                    return;
                }
                await stopCamera();
            } catch (error) {
                status.textContent = 'The camera could not pause after reading the QR code. Close and reopen the scanner.';
                status.classList.add('visible');
                nextButton.hidden = false;
                console.error('Unable to pause the event QR camera after a scan:', error);
                submitting = false;
                return;
            }
            if (stopped) {
                submitting = false;
                return;
            }
            const form = new FormData();
            form.append('token', decoded.trim());
            form.append('event_id', eventId);
            if (lateReason) form.append('late_reason', lateReason);
            try {
                const response = await fetch('auth/scan_event_qr.php', { method: 'POST', body: form });
                const data = await response.json();
                if (stopped) return;
                status.textContent = data.message || 'Attendance scan complete.';
                status.classList.add('visible');
                if (data.details) {
                    const details = data.details;
                    let detailCard = overlay.querySelector('.scan-attendee-details');
                    if (!detailCard) {
                        detailCard = document.createElement('section');
                        detailCard.className = 'scan-attendee-details';
                        overlay.querySelector('.scanner-box').appendChild(detailCard);
                    }
                    const dateTime = value => CampusTime.formatDateTime(value);
                    const arrivalStatus = details.checked_in_at
                        ? (details.is_late ? 'Late' : 'On time')
                        : (details.is_late ? 'Late arrival' : 'Not checked in');
                    const departureStatus = details.checked_out_at
                        ? (details.is_early_departure ? 'Left early' : 'On time')
                        : 'Not checked out';
                    detailCard.innerHTML = `<h3>${escapeHtml(details.full_name)}</h3>
                        ${details.id_photo ? `<img class="scan-id-photo" src="${escapeHtml(details.id_photo)}" alt="ID photo of ${escapeHtml(details.full_name)}">` : '<p class="scan-no-photo">No ID photo on file.</p>'}
                        <dl><dt>USN</dt><dd>${escapeHtml(details.usn)}</dd>
                        <dt>Section</dt><dd>${escapeHtml(details.section || '—')}</dd>
                        <dt>Program</dt><dd>${escapeHtml(details.program || '—')}</dd>
                        <dt>Adviser</dt><dd>${escapeHtml(details.adviser || '—')}</dd>
                        <dt>Event</dt><dd>${escapeHtml(details.event_name)}</dd>
                        <dt>Next action</dt><dd>${escapeHtml(details.next_action === 'check_out' ? 'Check-out' : details.next_action === 'complete' ? 'Complete' : 'Check-in')}</dd>
                        <dt>Time in</dt><dd>${escapeHtml(dateTime(details.checked_in_at))}</dd>
                        <dt>Arrival</dt><dd>${escapeHtml(arrivalStatus)}</dd>
                        <dt>Late reason</dt><dd>${escapeHtml(details.late_reason || '—')}</dd>
                        <dt>Time out</dt><dd>${escapeHtml(dateTime(details.checked_out_at))}</dd>
                        <dt>Departure</dt><dd>${escapeHtml(departureStatus)}</dd>
                        <dt>Check-in window</dt><dd>${escapeHtml(dateTime(details.valid_from))} – ${escapeHtml(dateTime(details.valid_until))}</dd></dl>`;
                }
                if (data.needs_late_reason) {
                    pendingLateToken = decoded.trim();
                    lateReasonDescription.firstChild.textContent = `${data.details?.full_name || 'This student'} arrived after the event start. Enter a reason for the late arrival.`;
                    lateReasonField.value = '';
                    lateReasonForm.hidden = false;
                    lateReasonField.focus();
                    return;
                }
                if (data.success) {
                    nextButton.hidden = false;
                    await showRoster(eventId, host);
                } else {
                    nextButton.hidden = false;
                }
            } catch {
                if (stopped) return;
                const status = overlay.querySelector('.scanner-message');
                status.textContent = 'Could not record attendance. Try again.';
                status.classList.add('visible');
                nextButton.hidden = false;
            } finally {
                submitting = false;
            }
        };
        lateReasonForm.addEventListener('submit', event => {
            event.preventDefault();
            const reason = lateReasonField.value.trim();
            if (!reason) {
                lateReasonField.setCustomValidity('Please enter a reason for the late arrival.');
                lateReasonField.reportValidity();
                return;
            }
            lateReasonField.setCustomValidity('');
            const token = pendingLateToken;
            pendingLateToken = '';
            lateReasonForm.hidden = true;
            if (token) handleDecoded(token, reason);
        });
        lateReasonField.addEventListener('input', () => lateReasonField.setCustomValidity(''));
        lateReasonForm.querySelector('.scanner-late-cancel').addEventListener('click', () => {
            pendingLateToken = '';
            lateReasonForm.hidden = true;
            nextButton.hidden = false;
            const status = overlay.querySelector('.scanner-message');
            status.textContent = 'Late check-in was not recorded. Scan again when ready.';
            status.classList.add('visible');
        });
        photoButton.addEventListener('click', () => photoInput.click());
        photoInput.addEventListener('change', async () => {
            const image = photoInput.files?.[0];
            if (!image) return;
            const status = overlay.querySelector('.scanner-message');
            status.textContent = 'Reading QR from camera photo…';
            status.classList.add('visible');
            try {
                await handleDecoded(await scanner.scanFile(image, true));
            } catch {
                status.textContent = 'Could not read a QR code from that photo. Try again with the code in focus and fully visible.';
                status.classList.add('visible');
            } finally {
                photoInput.value = '';
            }
        });
        const cameraConfig = {
            fps: 12,
            qrbox: (viewfinderWidth, viewfinderHeight) => {
                const size = Math.floor(Math.min(viewfinderWidth, viewfinderHeight, window.innerWidth * 0.72, 320));
                return { width: size, height: size };
            }
        };
        const startCamera = async camera => {
            await scanner.start(camera, cameraConfig, handleDecoded, () => {});
            cameraRunning = true;
        };
        const startLiveCamera = async () => {
            try {
                await startCamera({ facingMode: 'environment' });
            } catch (error) {
                if (stopped) return;
                if (/NotAllowedError|PermissionDenied|permission/i.test(`${error?.name || ''} ${error?.message || error}`)) throw error;
                await new Promise(resolve => setTimeout(resolve, 300));
                try {
                    const cameras = await Html5Qrcode.getCameras();
                    const candidates = cameras.slice().sort((first, second) =>
                        Number(/back|rear|environment/i.test(second.label)) - Number(/back|rear|environment/i.test(first.label))
                    );
                    let lastError = error;
                    for (const camera of candidates) {
                        if (stopped) return;
                        try {
                            await startCamera(camera.id);
                            return;
                        } catch (retryError) {
                            lastError = retryError;
                        }
                    }
                    throw lastError;
                } catch (cameraListError) {
                    throw new Error(`${error.message || error}; unable to start a listed camera: ${cameraListError.message || cameraListError}`);
                }
            }
        };
        const showCameraError = error => {
            if (stopped) return;
            const status = overlay.querySelector('.scanner-message');
            const cameraError = `${error?.name || ''} ${error?.message || error}`;
            if (/NotAllowedError|PermissionDenied|permission/i.test(cameraError)) {
                status.textContent = 'Camera permission was blocked. Allow camera access for this site in your browser settings, then retry. You can also use the camera photo option.';
            } else if (/AbortError|timeout/i.test(cameraError)) {
                status.textContent = 'Camera startup timed out. Close other apps using the camera, then retry the live camera or use the camera photo option.';
            } else if (/NotReadableError|Could not start video source|overlay|bubble|in use/i.test(cameraError)) {
                status.textContent = 'Camera could not start. Close other apps using the camera and any floating bubbles, screen filters, or overlays, then retry. You can also use the camera photo option.';
            } else {
                status.textContent = `Live camera unavailable: ${cameraError.trim()}. Check camera permission and use HTTPS, or try the camera photo option.`;
            }
            status.classList.add('visible');
            retryButton.hidden = false;
            photoButton.hidden = false;
        };
        const tryStartingCamera = () => {
            if (stopped || cameraStartPromise) return cameraStartPromise;
            overlay.querySelector('#eventQrReader').hidden = false;
            nextButton.hidden = true;
            retryButton.hidden = true;
            const status = overlay.querySelector('.scanner-message');
            status.textContent = 'Starting camera…';
            status.classList.add('visible');
            const startup = startLiveCamera().catch(showCameraError).finally(() => {
                if (cameraStartPromise === startup) cameraStartPromise = null;
            });
            cameraStartPromise = startup;
            return cameraStartPromise;
        };
        nextButton.addEventListener('click', tryStartingCamera);
        retryButton.addEventListener('click', tryStartingCamera);
        tryStartingCamera();
    }

    function getEventCategory(event, now = new Date()) {
        if (event.status === 'rejected') return 'rejected';
        const startsAt = CampusTime.parse(`${event.date_of_use} ${event.time_start}`);
        const endsAt = CampusTime.parse(`${event.date_of_use} ${event.time_end}`);
        if (endsAt < now) return 'history';
        if (startsAt <= now) return 'ongoing';
        return 'hosted';
    }

    async function openAvailableScanner(host) {
        try {
            const response = await fetch('auth/hosted_events.php', { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Unable to load scannable events.');

            const now = new Date();
            const eligible = data.data.filter(event => {
                if (event.status !== 'approved' || !Number(event.can_scan)) return false;
                const startsAt = CampusTime.parse(`${event.date_of_use} ${event.time_start}`);
                const endsAt = CampusTime.parse(`${event.date_of_use} ${event.time_end}`);
                const checkInWindow = now >= new Date(startsAt.getTime() - 30 * 60 * 1000) && now <= endsAt;
                return checkInWindow || Number(event.pending_checkout_count) > 0;
            });
            if (!eligible.length) {
                alert('There are no events available for QR attendance scanning right now.');
                return;
            }

            const launch = event => {
                host.hidden = false;
                showRoster(event.event_id, host);
                openScanner(event.event_id, host);
            };
            if (eligible.length === 1) {
                launch(eligible[0]);
                return;
            }

            const overlay = document.createElement('div');
            overlay.className = 'modal-overlay active scanner-overlay';
            overlay.innerHTML = `<div class="modal-box scanner-box"><button type="button" class="modal-close" aria-label="Close"><i class="fa-solid fa-xmark"></i></button><h2 class="modal-title">Choose an event</h2><p class="modal-subtitle">Select which event to scan attendance for.</p><div class="hosted-event-actions">${eligible.map(event => `<button type="button" class="action-btn" data-event-scan="${Number(event.event_id)}"><i class="fa-solid fa-camera"></i> ${escapeHtml(event.event_name)} · ${escapeHtml(event.venue_name)}</button>`).join('')}</div></div>`;
            document.body.appendChild(overlay);
            document.body.style.overflow = 'hidden';
            const close = () => {
                overlay.remove();
                document.body.style.overflow = '';
            };
            overlay.querySelector('.modal-close').addEventListener('click', close);
            overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
            overlay.querySelectorAll('[data-event-scan]').forEach(button => button.addEventListener('click', () => {
                const selected = eligible.find(event => Number(event.event_id) === Number(button.dataset.eventScan));
                close();
                if (selected) launch(selected);
            }));
        } catch (error) {
            alert(error.message || 'Unable to open the QR scanner.');
        }
    }

    function eventCard(event, category) {
        const eventId = Number(event.event_id);
        const statusText = category === 'ongoing' ? 'On-going'
            : category === 'rejected' ? 'Rejected'
                : category === 'history' ? 'History' : 'Hosted';
        const audience = event.target_course || event.target_department || 'All students';
        const searchText = `${event.event_name} ${event.venue_name} ${event.target_course || ''} ${event.target_department || ''} ${event.host_name || ''}`.toLowerCase();
        const canScanNow = category === 'ongoing'
            || (category === 'history' && Number(event.pending_checkout_count) > 0);
        const attendanceActions = event.status === 'approved'
            ? `${Number(event.can_manage_scanners) ? `<button class="action-btn" data-manage-scanners="${eventId}"><i class="fa-solid fa-user-shield"></i> Manage scanners</button>` : ''}<button class="action-btn" data-roster="${eventId}"><i class="fa-solid fa-users"></i> View attendance</button>${canScanNow && Number(event.can_scan) ? `<button class="action-btn primary-scan-btn" data-scan="${eventId}"><i class="fa-solid fa-camera"></i> ${category === 'history' ? 'Scan check-out' : 'Scan QR'}</button>` : ''}`
            : '';
        const rejection = event.status === 'rejected'
            ? `<div class="event-rejection-reason"><strong>Reason</strong><span>${escapeHtml(event.rejection_reason || 'No reason provided.')}</span></div>`
            : '';
        const attendanceStats = event.status === 'approved'
            ? `<div class="hosted-event-stats"><span><strong>${Number(event.attendee_count || 0)}</strong> students</span><span><strong>${Number(event.attended_count || 0)}</strong> attended</span><span><strong>${Number(event.late_count || 0)}</strong> late</span><span><strong>${Number(event.checked_out_count || 0)}</strong> checked out</span><span><strong>${Number(event.pending_checkout_count || 0)}</strong> pending check-out</span><span><strong>${Number(event.not_checked_in_count || 0)}</strong> not checked in</span><span><strong>${Number(event.absent_count || 0)}</strong> absent</span><span><strong>${Number(event.unavailable_count || 0)}</strong> unable to attend</span></div>`
            : '';

        return `<article class="hosted-event-card" data-search="${escapeHtml(searchText)}">
            <div class="hosted-event-heading"><div><span class="dashboard-eyebrow"><i class="fa-solid fa-calendar-check"></i> ${escapeHtml(statusText)} · ${escapeHtml(audience)}</span><h3>${escapeHtml(event.event_name)}</h3><p>${escapeHtml(event.venue_name)}${event.host_name ? ` · ${escapeHtml(event.host_name)}` : ''}</p></div>
            <span class="hosted-event-date">${escapeHtml(dateLabel(event.date_of_use))}<br>${escapeHtml(timeLabel(event.time_start))} – ${escapeHtml(timeLabel(event.time_end))}</span></div>
            ${attendanceStats}${rejection}
            ${attendanceActions ? `<div class="hosted-event-actions">${attendanceActions}</div><div class="hosted-event-roster" id="event-roster-${eventId}" hidden></div>` : ''}
            ${Number(event.can_manage_scanners) && event.status === 'approved' ? `<div class="hosted-event-scanners" id="event-scanners-${eventId}" hidden></div>` : ''}
        </article>`;
    }

    async function renderEvents(container) {
        container.innerHTML = '<div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i><span>Loading event history…</span></div>';
        try {
            const response = await fetch('auth/hosted_events.php', { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Unable to load events.');

            const categories = [
                { id: 'ongoing', label: 'On-going' },
                { id: 'rejected', label: 'Rejected' },
                { id: 'hosted', label: 'Hosted' },
                { id: 'history', label: 'History' },
            ];
            let activeCategory = 'ongoing';
            let searchQuery = '';
            const events = data.data;
            const getMatchingEvents = category => events.filter(event => getEventCategory(event) === category);

            container.innerHTML = `<div class="event-history-toolbar">
                <label class="event-category-control"><span>Category</span><span class="event-category-select-wrap"><select class="event-category-select" aria-label="Choose event category">
                    ${categories.map(category => `<option value="${category.id}">${category.label} (${getMatchingEvents(category.id).length})</option>`).join('')}
                </select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></span></label>
                <label class="event-search-wrap"><i class="fa-solid fa-magnifying-glass"></i><input type="search" class="event-search" placeholder="Search event, venue, course, or department…" aria-label="Search events"></label>
            </div><div class="event-history-list" role="tabpanel"></div>`;

            const list = container.querySelector('.event-history-list');
            const categorySelect = container.querySelector('.event-category-select');
            const renderCategory = () => {
                const matching = getMatchingEvents(activeCategory).filter(event => {
                    const searchable = `${event.event_name} ${event.venue_name} ${event.target_course || ''} ${event.target_department || ''} ${event.host_name || ''}`.toLowerCase();
                    return searchable.includes(searchQuery);
                });
                if (!matching.length) {
                    const emptyText = searchQuery ? 'No events match your search.' : `There are no ${categories.find(category => category.id === activeCategory).label.toLowerCase()} events.`;
                    list.innerHTML = `<div class="empty-state"><i class="fa-solid fa-calendar-xmark"></i><span>${escapeHtml(emptyText)}</span></div>`;
                    return;
                }
                list.innerHTML = matching.map(event => eventCard(event, activeCategory)).join('');
                list.querySelectorAll('[data-roster]').forEach(button => button.addEventListener('click', () => {
                    const roster = list.querySelector(`#event-roster-${button.dataset.roster}`);
                    roster.hidden = !roster.hidden;
                    if (!roster.hidden) showRoster(button.dataset.roster, roster);
                }));
                list.querySelectorAll('[data-scan]').forEach(button => button.addEventListener('click', () => {
                    const roster = list.querySelector(`#event-roster-${button.dataset.scan}`);
                    roster.hidden = false;
                    openScanner(button.dataset.scan, roster);
                }));
                list.querySelectorAll('[data-manage-scanners]').forEach(button => button.addEventListener('click', () => {
                    const panel = list.querySelector(`#event-scanners-${button.dataset.manageScanners}`);
                    panel.hidden = !panel.hidden;
                    if (!panel.hidden) showScannerAuthorizations(button.dataset.manageScanners, panel);
                }));
            };

            categorySelect.addEventListener('change', () => {
                activeCategory = categorySelect.value;
                renderCategory();
            });
            container.querySelector('.event-search').addEventListener('input', inputEvent => {
                searchQuery = inputEvent.target.value.trim().toLowerCase();
                renderCategory();
            });
            renderCategory();
        } catch (error) {
            container.innerHTML = `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(error.message)}</span></div>`;
        }
    }

    async function showScannerAuthorizations(eventId, host) {
        host.innerHTML = '<div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i><span>Loading authorized scanners…</span></div>';
        try {
            const response = await fetch(`auth/event_scan_authorizations.php?event_id=${encodeURIComponent(eventId)}`);
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load scanner access.');
            const options = data.eligible.map(person => `<option value="${Number(person.id)}">${escapeHtml(person.full_name)} · ${escapeHtml(person.role)} · ${escapeHtml(person.user_id)}</option>`).join('');
            host.innerHTML = `<section class="scanner-access-panel"><h4>Authorized event scanners</h4>
                ${options ? `<form class="scanner-access-form"><select name="user_id" required><option value="">Choose a student or teacher</option>${options}</select><button class="action-btn" type="submit"><i class="fa-solid fa-user-plus"></i> Add scanner</button></form>` : '<p>No other active student or teacher accounts are available.</p>'}
                ${data.authorized.length ? `<ul>${data.authorized.map(person => `<li>${escapeHtml(person.full_name)} <span>${escapeHtml(person.role)} · ${escapeHtml(person.user_id)}</span><button type="button" class="action-btn" data-remove-scanner="${Number(person.id)}">Remove</button></li>`).join('')}</ul>` : '<p>No additional scanners authorized.</p>'}</section>`;
            const submit = host.querySelector('.scanner-access-form');
            if (submit) submit.addEventListener('submit', async event => {
                event.preventDefault();
                await updateScannerAuthorization(eventId, submit.elements.user_id.value, 'add', host);
            });
            host.querySelectorAll('[data-remove-scanner]').forEach(button => button.addEventListener('click', async () => {
                await updateScannerAuthorization(eventId, button.dataset.removeScanner, 'remove', host);
            }));
        } catch (error) {
            host.innerHTML = `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(error.message)}</span></div>`;
        }
    }

    async function updateScannerAuthorization(eventId, userId, action, host) {
        const form = new FormData();
        form.append('event_id', eventId);
        form.append('user_id', userId);
        form.append('action', action);
        try {
            const response = await fetch('auth/event_scan_authorizations.php', { method: 'POST', body: form });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not update scanner access.');
            await showScannerAuthorizations(eventId, host);
        } catch (error) {
            host.insertAdjacentHTML('afterbegin', `<p class="scanner-access-error">${escapeHtml(error.message)}</p>`);
        }
    }

    window.EventTools = { renderEvents, showRoster, openScanner, openAvailableScanner };
})();
