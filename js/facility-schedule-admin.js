(() => {
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[character]));
    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    const timeLabel = value => {
        const [hour, minute] = String(value || '').split(':');
        return `${Number(hour) % 12 || 12}:${minute || '00'} ${Number(hour) >= 12 ? 'PM' : 'AM'}`;
    };
    const dateLabel = value => new Date(`${value}T00:00:00`).toLocaleDateString('en-PH', {
        year: 'numeric', month: 'short', day: 'numeric'
    });

    async function request(url, options = {}) {
        const response = await fetch(url, options);
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'The request could not be completed.');
        return data;
    }

    function historyValues(serialized) {
        if (!serialized) return '—';
        try {
            return JSON.stringify(JSON.parse(serialized), null, 2);
        } catch {
            return serialized;
        }
    }

    async function render(container, notice = '') {
        container.innerHTML = '<div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i><span>Loading facility schedules…</span></div>';
        try {
            const data = await request('auth/facility_schedule_admin.php', { cache: 'no-store' });
            container._facilitySchedules = data.schedules;
            const facilityChoices = data.facilities.map(name => `<option value="${escapeHtml(name)}"></option>`).join('');
            const scheduleRows = data.schedules.length
                ? data.schedules.map(schedule => `<tr>
                    <td>${escapeHtml(schedule.facility_name)}</td>
                    <td>${escapeHtml(schedule.title)}${schedule.details ? `<small>${escapeHtml(schedule.details)}</small>` : ''}</td>
                    <td>${escapeHtml(schedule.day_of_week)}</td>
                    <td>${escapeHtml(timeLabel(schedule.time_start))} – ${escapeHtml(timeLabel(schedule.time_end))}</td>
                    <td class="facility-schedule-actions">
                        <button type="button" class="action-btn" data-edit-schedule="${Number(schedule.id)}"><i class="fa-solid fa-pen"></i> Edit</button>
                        <button type="button" class="action-btn facility-schedule-delete" data-delete-schedule="${Number(schedule.id)}"><i class="fa-solid fa-trash"></i> Delete</button>
                    </td>
                </tr>`).join('')
                : '<tr><td colspan="5" class="facility-schedule-empty">No facility schedules yet. Add one or import a CSV.</td></tr>';
            const historyRows = data.history.length
                ? data.history.map(entry => `<details class="facility-schedule-history-entry">
                    <summary><span>${escapeHtml(entry.action)} · ${escapeHtml(entry.facility_name)}</span><time>${escapeHtml(new Date(String(entry.changed_at).replace(' ', 'T')).toLocaleString('en-PH'))}</time></summary>
                    <p><strong>Changed by:</strong> ${escapeHtml(entry.admin_name || 'System')}</p>
                    <p><strong>Reason:</strong> ${escapeHtml(entry.reason)}</p>
                    <div class="facility-schedule-history-values">
                        <div><strong>Before</strong><pre>${escapeHtml(historyValues(entry.old_values))}</pre></div>
                        <div><strong>After</strong><pre>${escapeHtml(historyValues(entry.new_values))}</pre></div>
                    </div>
                </details>`).join('')
                : '<p class="facility-schedule-empty">No schedule changes recorded yet.</p>';
            const eventRows = data.events.length
                ? data.events.map(event => `<form class="event-calendar-link-form">
                    <input type="hidden" name="event_id" value="${Number(event.id)}">
                    <div class="event-calendar-link-heading"><strong>${escapeHtml(event.event_name)}</strong><span>${escapeHtml(event.venue_name)} · ${escapeHtml(dateLabel(event.date_of_use))} · ${escapeHtml(timeLabel(event.time_start))}</span></div>
                    <label>Event information URL<input type="url" name="calendar_url" maxlength="2048" placeholder="https://…" value="${escapeHtml(event.calendar_url || '')}"></label>
                    <label>Link label<input type="text" name="link_label" maxlength="120" placeholder="Event details" value="${escapeHtml(event.link_label || '')}"></label>
                    <div class="facility-schedule-actions"><button type="submit" class="action-btn"><i class="fa-solid fa-link"></i> Save link</button>${event.calendar_url ? `<button type="button" class="action-btn facility-schedule-delete" data-clear-calendar-link="${Number(event.id)}">Remove link</button>` : ''}</div>
                </form>`).join('')
                : '<p class="facility-schedule-empty">No upcoming approved events to link yet.</p>';

            container.innerHTML = `<div class="facility-schedule-admin">
                <p class="facility-schedule-notice" role="status" ${notice ? '' : 'hidden'}>${escapeHtml(notice)}</p>
                <section class="facility-schedule-panel">
                    <div class="facility-schedule-panel-heading"><div><p class="dashboard-eyebrow">Facility operations</p><h2>Manage facility schedules</h2></div><span>${data.schedules.length} schedule${data.schedules.length === 1 ? '' : 's'}</span></div>
                    <p class="facility-schedule-help">Add or edit recurring facility schedules. A reason is required for every change and is saved to the history.</p>
                    <form id="facilityScheduleForm" class="facility-schedule-form" data-mode="save">
                        <input type="hidden" name="id">
                        <label>Facility<input name="facility_name" list="facilityScheduleFacilities" maxlength="150" placeholder="e.g. Room 101" required><datalist id="facilityScheduleFacilities">${facilityChoices}</datalist></label>
                        <label>Schedule title<input name="title" maxlength="150" placeholder="e.g. Demonstration schedule" required></label>
                        <label>Day<select name="day_of_week" required>${days.map(day => `<option value="${day}">${day}</option>`).join('')}</select></label>
                        <label>Starts<input type="time" name="time_start" required></label>
                        <label>Ends<input type="time" name="time_end" required></label>
                        <label class="facility-schedule-wide">Details<textarea name="details" maxlength="2000" rows="2" placeholder="Optional notes"></textarea></label>
                        <label class="facility-schedule-wide">Required reason<textarea name="reason" maxlength="1000" rows="2" placeholder="Why is this schedule being added, changed, or removed?" required></textarea></label>
                        <div class="facility-schedule-actions facility-schedule-wide"><button type="submit" class="action-btn" id="facilityScheduleSubmit"><i class="fa-solid fa-floppy-disk"></i> Add schedule</button><button type="button" class="action-btn" id="facilityScheduleCancel" hidden>Cancel</button></div>
                    </form>
                    <div class="facility-schedule-table-wrap"><table class="facility-schedule-table"><thead><tr><th>Facility</th><th>Schedule</th><th>Day</th><th>Time</th><th>Actions</th></tr></thead><tbody>${scheduleRows}</tbody></table></div>
                </section>
                <section class="facility-schedule-panel">
                    <div class="facility-schedule-panel-heading"><div><p class="dashboard-eyebrow">Bulk tools</p><h2>Import schedules from CSV</h2></div><button type="button" class="action-btn" id="facilityScheduleTemplate"><i class="fa-solid fa-download"></i> CSV template</button></div>
                    <p class="facility-schedule-help">Required columns: <code>facility,title,day,start_time,end_time</code>. Optional: <code>details</code>. Use 24-hour times such as 09:00. Rows are grouped by facility automatically.</p>
                    <form id="facilityScheduleImportForm" class="facility-schedule-import">
                        <label>Schedule CSV<input type="file" name="schedule_file" accept=".csv,text/csv" required></label>
                        <label>Required reason for this import<textarea name="reason" maxlength="1000" rows="2" placeholder="Why are these schedules being imported?" required></textarea></label>
                        <button type="submit" class="action-btn"><i class="fa-solid fa-file-import"></i> Import schedules</button>
                    </form>
                </section>
                <section class="facility-schedule-panel">
                    <div class="facility-schedule-panel-heading"><div><p class="dashboard-eyebrow">Event information</p><h2>Calendar links</h2></div></div>
                    <p class="facility-schedule-help">Add an external information link to an approved event. It will appear with that event on the public campus calendar.</p>
                    <div class="event-calendar-links">${eventRows}</div>
                </section>
                <section class="facility-schedule-panel">
                    <div class="facility-schedule-panel-heading"><div><p class="dashboard-eyebrow">Audit log</p><h2>Schedule change history</h2></div><span>Latest ${data.history.length}</span></div>
                    <p class="facility-schedule-help">Each entry records the before-and-after values, administrator, timestamp, and required reason.</p>
                    <div class="facility-schedule-history">${historyRows}</div>
                </section>
            </div>`;

            bindScheduleForm(container);
            bindImportForm(container);
            bindEventLinkForms(container);
        } catch (error) {
            container.innerHTML = `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(error.message)}</span></div>`;
        }
    }

    function showNotice(container, message, isError = false) {
        const notice = container.querySelector('.facility-schedule-notice');
        if (notice) {
            notice.textContent = message;
            notice.hidden = false;
            notice.classList.toggle('is-error', isError);
        }
    }

    function fillForm(form, schedule, mode) {
        form.reset();
        form.elements.id.value = schedule ? schedule.id : '';
        form.elements.facility_name.value = schedule ? schedule.facility_name : '';
        form.elements.title.value = schedule ? schedule.title : '';
        form.elements.day_of_week.value = schedule ? schedule.day_of_week : 'Monday';
        form.elements.time_start.value = schedule ? String(schedule.time_start).slice(0, 5) : '';
        form.elements.time_end.value = schedule ? String(schedule.time_end).slice(0, 5) : '';
        form.elements.details.value = schedule ? schedule.details || '' : '';
        form.elements.reason.value = '';
        form.dataset.mode = mode;
        ['facility_name', 'title', 'day_of_week', 'time_start', 'time_end', 'details'].forEach(name => {
            form.elements[name].disabled = mode === 'delete';
        });
        form.querySelector('#facilityScheduleSubmit').innerHTML = mode === 'delete'
            ? '<i class="fa-solid fa-trash"></i> Delete schedule'
            : schedule ? '<i class="fa-solid fa-floppy-disk"></i> Save changes' : '<i class="fa-solid fa-floppy-disk"></i> Add schedule';
        form.querySelector('#facilityScheduleCancel').hidden = !schedule;
    }

    function bindScheduleForm(container) {
        const form = container.querySelector('#facilityScheduleForm');
        const submit = form.querySelector('#facilityScheduleSubmit');
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (!form.reportValidity()) return;
            submit.disabled = true;
            const payload = new FormData(form);
            payload.set('action', form.dataset.mode);
            await sendPayload(payload, container, submit);
        });
        container.querySelectorAll('[data-edit-schedule], [data-delete-schedule]').forEach(button => {
            button.addEventListener('click', () => {
                const schedule = container._facilitySchedules.find(item => Number(item.id) === Number(button.dataset.editSchedule || button.dataset.deleteSchedule));
                if (!schedule) return;
                fillForm(form, schedule, button.hasAttribute('data-delete-schedule') ? 'delete' : 'save');
                form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });
        container.querySelector('#facilityScheduleCancel').addEventListener('click', () => fillForm(form, null, 'save'));
    }

    async function sendPayload(payload, container, submit) {
        submit.disabled = true;
        try {
            const result = await request('auth/facility_schedule_admin.php', { method: 'POST', body: payload });
            await render(container, result.message);
        } catch (error) {
            showNotice(container, error.message, true);
            submit.disabled = false;
        }
    }

    function bindImportForm(container) {
        const form = container.querySelector('#facilityScheduleImportForm');
        form.addEventListener('submit', event => {
            event.preventDefault();
            if (!form.reportValidity()) return;
            const payload = new FormData(form);
            payload.set('action', 'import');
            const submit = form.querySelector('[type="submit"]');
            sendPayload(payload, container, submit);
        });
        container.querySelector('#facilityScheduleTemplate').addEventListener('click', () => {
            const csv = 'facility,title,day,start_time,end_time,details\r\nRoom 101,Demonstration schedule,Monday,09:00,11:00,Sample weekly schedule\r\n';
            const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            const link = document.createElement('a');
            link.href = url;
            link.download = 'facility-schedule-template.csv';
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        });
    }

    function bindEventLinkForms(container) {
        container.querySelectorAll('.event-calendar-link-form').forEach(form => {
            form.addEventListener('submit', event => {
                event.preventDefault();
                const payload = new FormData(form);
                payload.set('action', 'calendar_link');
                const submit = form.querySelector('[type="submit"]');
                sendPayload(payload, container, submit);
            });
        });
        container.querySelectorAll('[data-clear-calendar-link]').forEach(button => {
            button.addEventListener('click', async () => {
                const form = button.closest('form');
                form.elements.calendar_url.value = '';
                form.elements.link_label.value = '';
                const payload = new FormData(form);
                payload.set('action', 'calendar_link');
                await sendPayload(payload, container, button);
            });
        });
    }

    window.FacilityScheduleAdmin = { render };
})();
