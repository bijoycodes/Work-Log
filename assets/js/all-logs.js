/**
 * Work Log — [worklog_all_logs] (also the "All Work Logs" Elementor widget)
 *
 *   1. People list (left) — search, click to pick a person; hours in the range.
 *   2. Period filter      — Day (default) / Month / Week / Custom for the whole screen.
 *   3. List view          — one row per day: tasks and day total.
 *   4. Calendar view      — hours per day; hover for tasks, click to show them below.
 *   5. Export CSV         — the picked person's range (Date, Start, End, Task, Hours).
 *   6. Admins only        — add work for the picked person on any past day, and
 *                           edit / delete any of their tasks (form + row buttons).
 *
 * Weekends / holidays come from Attend Tech; without it no day is marked as off.
 * Same pattern as my-log.js: change `state`, then load() / render().
 * Needs common.js (window.WorkLog). Markup: templates/all-logs.php.
 */
(function () {
    'use strict';

    const WL = window.WorkLog;
    const { api, date, formatHours, hoursBetween, timeRange, escapeHtml, avatarInner, groupByDay, sumHours, tasksLabel, icon, config } = WL;
    const { __, sprintf } = WL.i18n;

    function init(app) {
        const ref = {};
        app.querySelectorAll('[data-ref]').forEach((el) => { ref[el.dataset.ref] = el; });
        const viewRadios = app.querySelectorAll('[data-view-switch]');

        /* --------------------------------------------------------------
         * State
         * -------------------------------------------------------------- */
        const state = {
            people: [],          // [{ id, name, meta, hours }]
            userId: 0,           // picked person
            view: app.dataset.view || 'list',
            search: '',
            selectedDay: null,   // day clicked in the calendar
            entries: [],         // picked person's entries in the range
            offDays: {},
            editingId: null,     // admin form: entry being edited, or null when adding
            saving: false,
        };
        let loadId = 0;

        // Admin form (only in the markup for admins)
        const canEdit = Boolean(config.canEditAll && ref.form);
        const form = canEdit ? setupForm() : null;

        const currentPerson = () => state.people.find((p) => p.id === state.userId);

        const picker = WL.createRangePicker({
            root: ref.range,
            onChange({ start, end }) {
                state.selectedDay = null;
                // Day picked → the form adds to that day
                if (form && state.editingId === null && start === end && start <= date.todayKey()) form.setDate(start);
                loadPeople();
            },
        });

        /* --------------------------------------------------------------
         * Data
         * -------------------------------------------------------------- */
        function track(job) {
            const id = ++loadId;
            app.setAttribute('data-loading', '');
            return job
                .then((apply) => { if (id === loadId) apply(); })
                .catch((error) => { if (id === loadId) WL.toast(error.message, 'danger'); })
                .finally(() => {
                    if (id !== loadId) return;
                    app.removeAttribute('data-loading');
                    render();
                });
        }

        /** People + their hours, then the picked person's log. */
        function loadPeople() {
            const { start, end } = picker.get();
            return track(api.people(start, end).then((people) => {
                state.people = people || [];
                if (!currentPerson()) {
                    const me = state.people.find((p) => p.id === Number(WL.config.userId));
                    state.userId = me ? me.id : (state.people[0] ? state.people[0].id : 0);
                }
                return () => {};
            })).then(loadPerson);
        }

        function loadPerson() {
            if (!state.userId) return Promise.resolve();
            const { start, end } = picker.get();
            const userId = state.userId;
            return track(Promise.all([api.entries(userId, start, end), api.offDays(userId, start, end)])
                .then(([entries, offDays]) => () => {
                    state.entries = entries;
                    state.offDays = offDays || {};
                }));
        }

        /* --------------------------------------------------------------
         * Render
         * -------------------------------------------------------------- */
        function render() {
            app.dataset.view = state.view;
            viewRadios.forEach((radio) => { radio.checked = radio.value === state.view; });

            renderPeople();
            ref.panel.hidden = !state.userId;
            if (!state.userId) return;

            renderHeader();
            if (state.view === 'list') renderDays();
            else renderCalendar();
        }

        function renderPeople() {
            const query  = state.search.toLowerCase();
            const people = state.people.filter((p) => p.name.toLowerCase().includes(query) || String(p.meta || '').toLowerCase().includes(query));
            const { start, end } = picker.get();

            /* translators: %s: date range, e.g. "December 2026" */
            ref.peopleTitle.textContent = sprintf(__('Hours · %s', 'worklog'), date.rangeLabel(start, end));

            if (!people.length) {
                ref.people.innerHTML = `<li class="wl-detail__hint">${escapeHtml(state.people.length ? __('No one found.', 'worklog') : __('Loading…', 'worklog'))}</li>`;
                return;
            }

            ref.people.innerHTML = people.map((p) => `
                <li class="wl-person" role="option" tabindex="0" data-user="${p.id}" aria-selected="${p.id === state.userId}">
                    <div class="wl-profile">
                        <span class="wl-profile__avatar">${avatarInner(p.name, p.avatar)}</span>
                        <div><div class="wl-profile__name">${escapeHtml(p.name)}</div><div class="wl-profile__meta">${escapeHtml(p.meta || '')}</div></div>
                    </div>
                    <span class="wl-person__hours" ${p.hours ? '' : 'data-empty'}>${formatHours(Number(p.hours) || 0)}</span>
                </li>`).join('');
        }

        function renderHeader() {
            const person = currentPerson() || { name: '', meta: '' };
            const days   = Object.keys(groupByDay(state.entries)).length;
            const total  = sumHours(state.entries);

            if (ref.avatar.dataset.user !== String(state.userId)) { // don't reload the same photo
                ref.avatar.innerHTML = avatarInner(person.name, person.avatar);
                ref.avatar.dataset.user = String(state.userId);
            }
            ref.name.textContent   = person.name;
            ref.meta.textContent   = person.meta || '';

            if (form) {
                /* translators: %s: person's name */
                ref.formTitle.textContent = sprintf(state.editingId !== null ? __('Edit task of %s', 'worklog') : __('Add work for %s', 'worklog'), person.name);
                form.render();
            }

            ref.statTotal.textContent = formatHours(total);
            ref.statDays.textContent  = String(days);
            ref.statAvg.textContent   = formatHours(days ? total / days : 0);
        }

        function offLabel(off) {
            return off === 'holiday' ? __('Holiday', 'worklog') : __('Weekend', 'worklog');
        }

        /** List view: every day of the range up to today, newest first. */
        function renderDays() {
            const todayKey = date.todayKey();
            const { start, end } = picker.get();
            const last  = end < todayKey ? end : todayKey;
            const byDay = groupByDay(state.entries);
            const rows  = [];

            for (let key = last; key >= start; key = date.addDays(key, -1)) {
                const dayEntries = byDay[key] || [];
                const off        = state.offDays[key];
                const addButton  = canEdit ? `<button type="button" class="wl-btn wl-btn--icon wl-day-add" data-action="add-day" data-key="${key}" aria-label="${escapeHtml(sprintf(__('Add work on %s', 'worklog'), date.pretty(key)))}" title="${escapeHtml(__('Add work on this day', 'worklog'))}">${icon('plus')}</button>` : '';
                const dateCell   = `<td><div class="wl-day"><b>${escapeHtml(date.short(key))}</b><span>${escapeHtml(date.weekday(key))}</span></div>${addButton}</td>`;

                if (dayEntries.length) {
                    const tasks = dayEntries.map((e) => `<li ${canEdit ? `class="wl-task--editable" data-id="${e.id}"` : ''} ${e.id === state.editingId ? 'data-editing' : ''}><span>${escapeHtml(e.task)}${timeRange(e) ? `<small>${escapeHtml(timeRange(e))}</small>` : ''}</span><span class="wl-tasks__hours">${formatHours(e.hours)}</span>${rowActions()}</li>`).join('');
                    rows.push(`<tr>${dateCell}<td><ul class="wl-tasks">${tasks}</ul></td><td class="wl-num">${formatHours(sumHours(dayEntries))}</td></tr>`);
                } else if (off) {
                    rows.push(`<tr data-row-state="${off}">${dateCell}<td>${escapeHtml(offLabel(off))}</td><td class="wl-num">—</td></tr>`);
                } else if (key === todayKey) {
                    rows.push(`<tr>${dateCell}<td class="wl-time-range">${escapeHtml(__('Nothing logged yet today', 'worklog'))}</td><td class="wl-num">${formatHours(0)}</td></tr>`);
                } else {
                    rows.push(`<tr data-row-state="missing">${dateCell}<td><span class="wl-missing">${escapeHtml(__('Not logged', 'worklog'))}</span></td><td class="wl-num">${formatHours(0)}</td></tr>`);
                }
            }

            ref.days.innerHTML = rows.join('') || `<tr><td colspan="3" class="wl-detail__hint">${escapeHtml(__('No days to show.', 'worklog'))}</td></tr>`;
            ref.listTotal.textContent = formatHours(sumHours(state.entries));
        }

        /** Calendar view: months + the clicked day's tasks. */
        function renderCalendar() {
            const { start, end } = picker.get();
            const byDay = groupByDay(state.entries);

            WL.renderCalendar(ref.calendar, {
                start,
                end,
                byDay,
                offDays: state.offDays,
                selectedKey: state.selectedDay,
                onSelect(key) { state.selectedDay = key; render(); },
            });

            const key = state.selectedDay;
            if (!key || key < start || key > end) {
                ref.detailTitle.textContent    = __('Pick a day', 'worklog');
                ref.detailSubtitle.textContent = '';
                ref.detail.innerHTML = `<div class="wl-detail__hint">${escapeHtml(__('Click a day in the calendar to see its tasks.', 'worklog'))}</div>`;
                return;
            }

            const dayEntries = byDay[key] || [];
            ref.detailTitle.textContent    = date.pretty(key);
            ref.detailSubtitle.textContent = `${tasksLabel(dayEntries.length)} · ${formatHours(sumHours(dayEntries))}`;

            if (!dayEntries.length) {
                const off = state.offDays[key];
                ref.detail.innerHTML = `<div class="wl-detail__hint">${escapeHtml(off ? offLabel(off) : __('Nothing logged on this day.', 'worklog'))}</div>`;
                return;
            }

            ref.detail.innerHTML = `
                <table class="wl-table">
                    <thead><tr><th class="wl-idx">#</th><th>${escapeHtml(__('Task', 'worklog'))}</th><th>${escapeHtml(__('Time', 'worklog'))}</th><th class="wl-num">${escapeHtml(__('Hours', 'worklog'))}</th>${canEdit ? '<th class="wl-actions"></th>' : ''}</tr></thead>
                    <tbody>${dayEntries.map((e, i) => `<tr data-id="${e.id}" ${e.id === state.editingId ? 'data-editing' : ''}><td class="wl-idx">${i + 1}</td><td>${escapeHtml(e.task)}</td><td class="wl-time-range">${escapeHtml(timeRange(e)) || '—'}</td><td class="wl-num">${formatHours(e.hours)}</td>${canEdit ? `<td>${rowActions()}</td>` : ''}</tr>`).join('')}</tbody>
                    <tfoot><tr><td class="wl-idx"></td><td>${escapeHtml(__('Total', 'worklog'))}</td><td></td><td class="wl-num">${formatHours(sumHours(dayEntries))}</td>${canEdit ? '<td></td>' : ''}</tr></tfoot>
                </table>`;
        }

        /** Edit / delete buttons for one task (admins). */
        function rowActions() {
            if (!canEdit) return '';
            return `<div class="wl-row-actions">
                <button type="button" class="wl-btn wl-btn--icon" data-action="edit" aria-label="${escapeHtml(__('Edit', 'worklog'))}" title="${escapeHtml(__('Edit', 'worklog'))}">${icon('edit')}</button>
                <button type="button" class="wl-btn wl-btn--icon" data-tone="danger" data-action="delete" aria-label="${escapeHtml(__('Delete', 'worklog'))}" title="${escapeHtml(__('Delete', 'worklog'))}">${icon('trash')}</button>
            </div>`;
        }

        /* --------------------------------------------------------------
         * Admin form: add for the picked person on any past day, edit, delete
         * (same rules as My Work Log, minus the "Editable days" lock).
         * -------------------------------------------------------------- */
        function setupForm() {
            const pickers = {};
            const fp = typeof window.flatpickr === 'function' ? window.flatpickr : null;

            if (fp) {
                ref.date.type = 'text';
                pickers.date = fp(ref.date, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'D, j M Y',
                    altInputClass: ref.date.className,
                    maxDate: date.todayKey(),
                    defaultDate: date.todayKey(),
                    locale: { firstDayOfWeek: config.startOfWeek },
                    disableMobile: true,
                });
                ['start', 'end'].forEach((name) => {
                    ref[name].type = 'text';
                    pickers[name] = fp(ref[name], {
                        enableTime: true,
                        noCalendar: true,
                        dateFormat: 'H:i',
                        time_24hr: config.time24,
                        altInput: true,
                        altFormat: config.time24 ? 'H:i' : 'h:i K',
                        altInputClass: ref[name].className,
                        minuteIncrement: 5,
                        allowInput: true,
                        onChange: updateHours,
                        onClose: updateHours,
                    });
                });
            } else {
                ref.start.addEventListener('input', updateHours);
                ref.end.addEventListener('input', updateHours);
            }

            function setField(name, value) {
                if (pickers[name]) {
                    if (value) pickers[name].setDate(value, false);
                    else pickers[name].clear(false);
                } else {
                    ref[name].value = value;
                }
            }

            function setDate(key) { setField('date', key); }

            function lockDate(locked) {
                ref.date.disabled = locked;
                if (pickers.date && pickers.date.altInput) pickers.date.altInput.disabled = locked;
            }

            function showError(message) {
                ref.error.textContent = message;
                ref.error.hidden = !message;
            }

            function updateHours() {
                const auto = Boolean(ref.start.value && ref.end.value);
                ref.hours.readOnly = auto;
                ref.hoursAuto.hidden = !auto;
                if (!auto) return;
                const hours = hoursBetween(ref.start.value, ref.end.value);
                ref.hours.value = hours === null ? '' : hours;
                showError(hours === null ? __('End time must be after the start time.', 'worklog') : '');
            }

            function reset() {
                const keepDate = ref.date.value || date.todayKey();
                state.editingId = null;
                ref.form.reset();
                setDate(keepDate);
                lockDate(false);
                setField('start', '');
                setField('end', '');
                updateHours();
                showError('');
            }

            function edit(entry) {
                state.editingId = entry.id;
                setDate(entry.date);
                lockDate(true); // the date of an entry never changes
                ref.task.value  = entry.task;
                ref.hours.value = entry.hours;
                setField('start', entry.start);
                setField('end', entry.end);
                updateHours();
                showError('');
                render();
                ref.editor.scrollIntoView({ behavior: 'smooth', block: 'center' });
                ref.task.focus({ preventScroll: true });
            }

            /** Same checks as the server; returns the values or null. */
            function read() {
                const day   = ref.date.value;
                const task  = ref.task.value.trim();
                const start = ref.start.value;
                const end   = ref.end.value;
                const hours = start && end ? hoursBetween(start, end) : parseFloat(ref.hours.value);
                const max   = config.maxDayHours;

                if (!day) { showError(__('Please pick a date.', 'worklog')); return null; }
                if (day > date.todayKey()) { showError(__('You cannot log work for a future day.', 'worklog')); return null; }
                if (!task) { showError(__('Please write a task name.', 'worklog')); ref.task.focus(); return null; }
                if (start && end && hours === null) { showError(__('End time must be after the start time.', 'worklog')); return null; }
                if (!(hours > 0) || hours > max) {
                    showError(sprintf(__('Hours must be more than 0 and at most %d.', 'worklog'), max));
                    ref.hours.focus();
                    return null;
                }
                // Day total (only known when the day is in the loaded range; the server always checks)
                const other = sumHours(state.entries.filter((e) => e.date === day && e.id !== state.editingId));
                if (other + hours > max) {
                    showError(sprintf(__('This day already has %1$s. A day can\'t be more than %2$d h.', 'worklog'), formatHours(other), max));
                    return null;
                }
                showError('');
                return { date: day, task, hours: Math.round(hours * 100) / 100, start, end };
            }

            function renderForm() {
                const editing = state.editingId !== null;
                ref.form.toggleAttribute('data-editing', editing);
                ref.cancel.hidden = !editing;
                ref.submit.disabled = state.saving;
                ref.submit.innerHTML = `${icon(editing ? 'check' : 'plus')} <span>${escapeHtml(editing ? __('Save', 'worklog') : __('Add', 'worklog'))}</span>`;
            }

            ref.form.addEventListener('submit', (event) => {
                event.preventDefault();
                if (state.saving || !state.userId) return;
                const values = read();
                if (!values) return;

                const editing = state.editingId !== null;
                const { date: day, ...fields } = values;
                const job = editing ? api.update(state.editingId, fields) : api.create({ ...values, user_id: state.userId });

                state.saving = true;
                renderForm();
                job.then(() => {
                    WL.toast(editing ? __('Task updated', 'worklog') : __('Task added', 'worklog'));
                    reset();
                    setDate(day);
                    return loadPeople(); // hours in the people list change too
                })
                    .then(() => ref.task.focus({ preventScroll: true }))
                    .catch((error) => showError(error.message))
                    .finally(() => { state.saving = false; render(); });
            });

            ref.cancel.addEventListener('click', () => { reset(); render(); });
            ref.form.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && state.editingId !== null) { reset(); render(); }
            });

            return { setDate, reset, edit, render: renderForm };
        }

        /** Edit / delete / add-on-day buttons in the list and the day detail. */
        function onRowAction(event) {
            const button = event.target.closest('[data-action]');
            if (!button || !form) return;

            if (button.dataset.action === 'add-day') {
                form.reset();
                form.setDate(button.dataset.key);
                render();
                ref.editor.scrollIntoView({ behavior: 'smooth', block: 'center' });
                ref.task.focus({ preventScroll: true });
                return;
            }

            const row   = button.closest('[data-id]');
            const entry = row && state.entries.find((e) => e.id === Number(row.dataset.id));
            if (!entry) return;

            if (button.dataset.action === 'edit') form.edit(entry);

            if (button.dataset.action === 'delete') {
                /* translators: %s: task name */
                if (!window.confirm(sprintf(__('Delete "%s"?', 'worklog'), entry.task))) return;
                button.disabled = true;
                api.remove(entry.id)
                    .then(() => {
                        if (state.editingId === entry.id) form.reset();
                        WL.toast(__('Task deleted', 'worklog'), 'danger');
                        return loadPeople();
                    })
                    .catch((error) => { button.disabled = false; WL.toast(error.message, 'danger'); });
            }
        }

        if (canEdit) {
            ref.days.addEventListener('click', onRowAction);
            ref.detail.addEventListener('click', onRowAction);
        }

        /* --------------------------------------------------------------
         * CSV export (made in the browser from the loaded entries)
         * -------------------------------------------------------------- */
        function exportCsv() {
            const person = currentPerson();
            const { start, end } = picker.get();
            const entries = state.entries.slice().sort((a, b) => a.date.localeCompare(b.date) || (a.start || '').localeCompare(b.start || '') || a.id - b.id);

            if (!person || !entries.length) { WL.toast(__('Nothing to export for this range', 'worklog'), 'danger'); return; }

            // Quote every cell; a leading = + - @ is prefixed so spreadsheets don't run it as a formula.
            const cell  = (v) => {
                let text = String(v);
                if (/^[=+\-@\t\r]/.test(text)) text = `'${text}`;
                return `"${text.replace(/"/g, '""')}"`;
            };
            const head  = [__('Date', 'worklog'), __('Start', 'worklog'), __('End', 'worklog'), __('Task', 'worklog'), __('Hours', 'worklog')];
            const lines = [head, ...entries.map((e) => [e.date, e.start, e.end, e.task, e.hours])];
            const csv   = '﻿' + lines.map((row) => row.map(cell).join(',')).join('\r\n');

            const slug = person.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || `user-${person.id}`;
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            link.download = `worklog-${slug}-${start}_${end}.csv`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
            /* translators: %s: e.g. "12 tasks" */
            WL.toast(sprintf(__('Exported %s', 'worklog'), tasksLabel(entries.length)));
        }

        /* --------------------------------------------------------------
         * Events
         * -------------------------------------------------------------- */
        function pickPerson(item) {
            if (!item) return;
            const id = Number(item.dataset.user);
            if (id === state.userId) return;
            state.userId = id;
            state.selectedDay = null;
            if (form) form.reset();
            state.entries = [];
            state.offDays = {};
            render();
            loadPerson();
        }

        ref.people.addEventListener('click', (event) => pickPerson(event.target.closest('[data-user]')));
        ref.people.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); pickPerson(event.target.closest('[data-user]')); }
        });

        ref.search.addEventListener('input', () => {
            state.search = ref.search.value.trim();
            renderPeople();
        });

        viewRadios.forEach((radio) => {
            radio.addEventListener('change', () => { state.view = radio.value; render(); });
        });

        ref.export.addEventListener('click', exportCsv);

        render();
        loadPeople();
    }

    WL.boot('all-logs', init);
})();
