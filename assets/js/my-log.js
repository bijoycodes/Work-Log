/**
 * Work Log — [worklog_my_log] (also the "My Work Log" Elementor widget)
 *
 *   1. List view     — one day's tasks; add, edit and delete them.
 *                      Start / end time are optional. When both are given,
 *                      Hours is worked out automatically (and locked).
 *   2. Day arrows    — previous / next day (not into the future).
 *   3. Calendar view — hours per day for a Month / Week / Custom range.
 *                      Weekends / holidays come from Attend Tech (none without it).
 *                      Hover a day to see its tasks; click it to open it in the list.
 *
 * Pattern: every action changes `state` (or saves through the REST API),
 * then calls load() / render(). render() rebuilds the screen from `state`.
 *
 * Needs common.js (window.WorkLog). Markup: templates/my-log.php.
 */
(function () {
    'use strict';

    const WL = window.WorkLog;
    const { api, date, formatHours, hoursBetween, timeRange, escapeHtml, groupByDay, sumHours, tasksLabel, daysLabel, icon, config } = WL;
    const { __, sprintf } = WL.i18n;

    function init(app) {
        /* --------------------------------------------------------------
         * Elements: every data-ref="name" inside the app becomes ref.name
         * -------------------------------------------------------------- */
        const ref = {};
        app.querySelectorAll('[data-ref]').forEach((el) => { ref[el.dataset.ref] = el; });
        const viewRadios = app.querySelectorAll('[data-view-switch]');

        /* --------------------------------------------------------------
         * State
         * -------------------------------------------------------------- */
        const state = {
            view: app.dataset.view || 'list',  // 'list' | 'calendar'
            day: date.todayKey(),               // day shown in the list
            dayEntries: [],                     // entries of that day
            editingId: null,                    // entry in the form, or null when adding
            calendar: { entries: [], offDays: {} },
            saving: false,
        };
        let loadId = 0; // ignore answers of older requests

        /* --------------------------------------------------------------
         * Time pickers: flatpickr shows "9:05 AM", the value stays "09:05".
         * Without flatpickr the browser's own <input type="time"> is used.
         * -------------------------------------------------------------- */
        const timePickers = {};
        if (typeof window.flatpickr === 'function') {
            ['start', 'end'].forEach((name) => {
                const input = ref[name];
                input.type = 'text';
                timePickers[name] = window.flatpickr(input, {
                    enableTime: true,
                    noCalendar: true,
                    dateFormat: 'H:i',
                    time_24hr: config.time24,
                    altInput: true,
                    altFormat: config.time24 ? 'H:i' : 'h:i K',
                    altInputClass: input.className,
                    minuteIncrement: 5,
                    allowInput: true,
                    onChange: updateHoursFromTimes,
                    onClose: updateHoursFromTimes,
                });
            });
        } else {
            ref.start.addEventListener('input', updateHoursFromTimes);
            ref.end.addEventListener('input', updateHoursFromTimes);
        }

        function setTime(name, value) {
            if (timePickers[name]) {
                if (value) timePickers[name].setDate(value, false);
                else timePickers[name].clear(false);
            } else {
                ref[name].value = value;
            }
        }

        /** Start + end → Hours = end − start (locked). Otherwise Hours is typed. */
        function updateHoursFromTimes() {
            const start = ref.start.value;
            const end   = ref.end.value;
            const auto  = Boolean(start && end);

            ref.hours.readOnly = auto;
            ref.hoursAuto.hidden = !auto;
            if (!auto) return;

            const hours = hoursBetween(start, end);
            if (hours === null) {
                ref.hours.value = '';
                showError(__('End time must be after the start time.', 'worklog'));
            } else {
                ref.hours.value = hours;
                showError('');
            }
        }

        // Calendar range (Month / Week / Custom)
        const picker = WL.createRangePicker({ root: ref.range, onChange: () => load() });

        /* --------------------------------------------------------------
         * Data
         * -------------------------------------------------------------- */
        function load() {
            const id = ++loadId;
            app.setAttribute('data-loading', '');

            let job;
            if (state.view === 'list') {
                job = api.entries(0, state.day, state.day).then((entries) => {
                    if (id === loadId) state.dayEntries = entries;
                });
            } else {
                const { start, end } = picker.get();
                job = Promise.all([api.entries(0, start, end), api.offDays(0, start, end)]).then(([entries, offDays]) => {
                    if (id === loadId) state.calendar = { entries, offDays: offDays || {} };
                });
            }

            return job
                .catch((error) => { if (id === loadId) WL.toast(error.message, 'danger'); })
                .finally(() => {
                    if (id !== loadId) return;
                    app.removeAttribute('data-loading');
                    render();
                });
        }

        /* --------------------------------------------------------------
         * Render
         * -------------------------------------------------------------- */
        function render() {
            app.dataset.view = state.view;
            viewRadios.forEach((radio) => { radio.checked = radio.value === state.view; });

            if (state.view === 'list') renderList();
            else renderCalendar();
        }

        function renderList() {
            const todayKey = date.todayKey();
            const isToday  = state.day === todayKey;
            const entries  = state.dayEntries;
            const total    = sumHours(entries);
            // Older than Settings → "Editable days": visible, but read-only
            const locked   = !config.canEditAll && Boolean(config.editableFrom) && state.day < config.editableFrom;

            ref.dayTitle.textContent    = isToday ? __('Today', 'worklog') : date.weekday(state.day);
            ref.daySubtitle.textContent = `${tasksLabel(entries.length)} · ${formatHours(total)}` + (locked ? ` · ${__('Locked', 'worklog')}` : '');
            ref.dayLabel.textContent    = date.pretty(state.day);
            ref.nextDay.disabled        = state.day >= todayKey;
            ref.todayBtn.hidden         = isToday;

            ref.rows.innerHTML = entries.map((entry, i) => `
                <tr data-id="${entry.id}" ${entry.id === state.editingId ? 'data-editing' : ''}>
                    <td class="wl-idx">${i + 1}</td>
                    <td>${escapeHtml(entry.task)}</td>
                    <td class="wl-time-range">${escapeHtml(timeRange(entry)) || '—'}</td>
                    <td class="wl-num">${formatHours(entry.hours)}</td>
                    <td>
                        <div class="wl-row-actions" ${locked ? 'hidden' : ''}>
                            <button type="button" class="wl-btn wl-btn--icon" data-action="edit" aria-label="${escapeHtml(__('Edit', 'worklog'))}" title="${escapeHtml(__('Edit', 'worklog'))}">${icon('edit')}</button>
                            <button type="button" class="wl-btn wl-btn--icon" data-tone="danger" data-action="delete" aria-label="${escapeHtml(__('Delete', 'worklog'))}" title="${escapeHtml(__('Delete', 'worklog'))}">${icon('trash')}</button>
                        </div>
                    </td>
                </tr>`).join('');

            ref.total.textContent = formatHours(total);
            ref.table.hidden = entries.length === 0;
            ref.empty.hidden = entries.length > 0;
            ref.form.hidden  = locked;
            ref.locked.hidden = !locked;
            ref.emptyText.textContent = locked
                ? __('This day is locked, so no work can be added.', 'worklog')
                : __('Type a task name and hours above, then press Add.', 'worklog');

            // Form: add vs edit
            const editing = state.editingId !== null;
            ref.form.toggleAttribute('data-editing', editing);
            ref.cancel.hidden = !editing;
            ref.submit.disabled = state.saving;
            ref.submit.innerHTML = `${icon(editing ? 'check' : 'plus')} <span>${escapeHtml(editing ? __('Save', 'worklog') : __('Add', 'worklog'))}</span>`;
        }

        function renderCalendar() {
            const { start, end } = picker.get();
            const { entries, offDays } = state.calendar;
            const byDay = groupByDay(entries);
            const days  = Object.keys(byDay).length;

            ref.monthTitle.textContent = date.rangeLabel(start, end);
            /* translators: 1: hours, e.g. "42 h", 2: number of days, e.g. "6 days" */
            ref.monthSubtitle.textContent = sprintf(__('%1$s logged on %2$s', 'worklog'), formatHours(sumHours(entries)), daysLabel(days));

            WL.renderCalendar(ref.calendar, {
                start,
                end,
                byDay,
                offDays,
                selectedKey: state.day,
                onSelect(key) { // open the day in the list view
                    goToDay(key);
                    state.view = 'list';
                    load();
                },
            });
        }

        /* --------------------------------------------------------------
         * Form
         * -------------------------------------------------------------- */
        function showError(message) {
            ref.error.textContent = message;
            ref.error.hidden = !message;
        }

        function resetForm() {
            state.editingId = null;
            ref.form.reset();
            setTime('start', '');
            setTime('end', '');
            updateHoursFromTimes();
            showError('');
        }

        /** Same checks as the server (EntryValidator). Returns the values or null. */
        function readForm() {
            const task  = ref.task.value.trim();
            const start = ref.start.value;
            const end   = ref.end.value;
            const hours = start && end ? hoursBetween(start, end) : parseFloat(ref.hours.value);
            const max   = config.maxDayHours;

            if (!task) { showError(__('Please write a task name.', 'worklog')); ref.task.focus(); return null; }
            if (start && end && hours === null) { showError(__('End time must be after the start time.', 'worklog')); return null; }
            if (!(hours > 0) || hours > max) {
                /* translators: %d: maximum hours in a day (24) */
                showError(sprintf(__('Hours must be more than 0 and at most %d.', 'worklog'), max));
                ref.hours.focus();
                return null;
            }

            const otherHours = sumHours(state.dayEntries.filter((e) => e.id !== state.editingId));
            if (otherHours + hours > max) {
                /* translators: 1: hours already logged, e.g. "20 h", 2: maximum hours (24) */
                showError(sprintf(__('This day already has %1$s. A day can\'t be more than %2$d h.', 'worklog'), formatHours(otherHours), max));
                ref.hours.focus();
                return null;
            }

            showError('');
            return { task, hours: Math.round(hours * 100) / 100, start, end };
        }

        function goToDay(key) {
            state.day = key;
            state.dayEntries = [];
            resetForm();
        }

        /* --------------------------------------------------------------
         * Events
         * -------------------------------------------------------------- */
        ref.form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (state.saving) return;
            const values = readForm();
            if (!values) return;

            const editing = state.editingId !== null;
            const job = editing ? api.update(state.editingId, values) : api.create({ ...values, date: state.day });

            state.saving = true;
            render();

            job.then(() => {
                WL.toast(editing ? __('Task updated', 'worklog') : __('Task added', 'worklog'));
                resetForm();
                return load();
            })
                .then(() => ref.task.focus())
                .catch((error) => showError(error.message))
                .finally(() => { state.saving = false; render(); });
        });

        ref.cancel.addEventListener('click', () => { resetForm(); render(); });

        ref.form.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && state.editingId !== null) { resetForm(); render(); }
        });

        ref.rows.addEventListener('click', (event) => {
            const button = event.target.closest('[data-action]');
            if (!button) return;

            const id    = Number(button.closest('tr').dataset.id);
            const entry = state.dayEntries.find((e) => e.id === id);
            if (!entry) return;

            if (button.dataset.action === 'edit') {
                state.editingId = id;
                ref.task.value  = entry.task;
                ref.hours.value = entry.hours;
                setTime('start', entry.start);
                setTime('end', entry.end);
                updateHoursFromTimes();
                showError('');
                render();
                ref.task.focus();
            }

            if (button.dataset.action === 'delete') {
                /* translators: %s: task name */
                if (!window.confirm(sprintf(__('Delete "%s"?', 'worklog'), entry.task))) return;
                button.disabled = true;
                api.remove(id)
                    .then(() => {
                        if (state.editingId === id) resetForm();
                        WL.toast(__('Task deleted', 'worklog'), 'danger');
                        return load();
                    })
                    .catch((error) => { button.disabled = false; WL.toast(error.message, 'danger'); });
            }
        });

        ref.prevDay.addEventListener('click', () => { goToDay(date.addDays(state.day, -1)); load(); });
        ref.nextDay.addEventListener('click', () => { goToDay(date.addDays(state.day, 1)); load(); });
        ref.todayBtn.addEventListener('click', () => { goToDay(date.todayKey()); load(); });

        viewRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                state.view = radio.value;
                if (state.view === 'calendar') resetForm();
                load();
            });
        });

        render();
        load();
    }

    WL.boot('my-log', init);
})();
