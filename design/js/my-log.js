/**
 * Work Log — Page 1: My Work Log
 *
 * What this file does:
 *   1. List view     — shows one day's tasks; add, edit and delete them.
 *                      Start / end time are optional. When both are given,
 *                      Hours is worked out automatically (and locked).
 *   2. Day arrows    — move to the previous / next day (not into the future).
 *   3. Calendar view — hours per day for a Month / Week / Custom range (flatpickr).
 *                      Hover a day to see its tasks; click it to open it in the list.
 *
 * How it works:
 *   - `state` holds everything that can change (view, day, entry being edited).
 *   - Every action changes `state` (or the store) and then calls render().
 *   - render() rebuilds the screen from `state`. Nothing else touches the DOM.
 *
 * Needs js/common.js first (window.WL).
 */
(function () {
    'use strict';

    const app = document.querySelector('[data-wl="my-log"]');
    if (!app) return;

    const { store, date, formatHours, hoursBetween, timeRange, escapeHtml, groupByDay, sumHours, CURRENT_USER_ID, MAX_DAY_HOURS } = WL;

    /* ------------------------------------------------------------------
     * Elements: every element with data-ref="name" becomes ref.name
     * ------------------------------------------------------------------ */
    const ref = {};
    app.querySelectorAll('[data-ref]').forEach((el) => { ref[el.dataset.ref] = el; });

    /* ------------------------------------------------------------------
     * State
     * ------------------------------------------------------------------ */
    const state = {
        view: 'list',                 // 'list' | 'calendar'
        day: date.todayKey(),         // day shown in the list, "YYYY-MM-DD"
        editingId: null,              // id of the entry in the form, or null when adding
    };

    /* ------------------------------------------------------------------
     * Time pickers (same setup as Attend Tech): shows "9:05 AM",
     * the input's value stays "09:05". Without flatpickr the browser's
     * own <input type="time"> is used.
     * ------------------------------------------------------------------ */
    const timePickers = {};
    if (typeof window.flatpickr === 'function') {
        ['start', 'end'].forEach((name) => {
            const input = ref[name];
            input.type = 'text';
            timePickers[name] = window.flatpickr(input, {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                altInput: true,
                altFormat: 'h:i K',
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

    /** Set (or clear) a time field: "09:05" or "". */
    function setTime(name, value) {
        if (timePickers[name]) {
            if (value) timePickers[name].setDate(value, false);
            else timePickers[name].clear(false);
        } else {
            ref[name].value = value;
        }
    }

    /**
     * Start + end given → Hours = end − start, and the Hours field is locked.
     * Otherwise Hours is typed by hand.
     */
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
            showError('End time must be after the start time.');
        } else {
            ref.hours.value = hours;
            showError('');
        }
    }

    // Calendar range (Month / Week / Custom). picker.get() → { start, end }
    const picker = WL.createRangePicker({
        root: ref.range,
        onChange: () => render(),
    });

    /* ------------------------------------------------------------------
     * Render
     * ------------------------------------------------------------------ */
    function render() {
        app.dataset.view = state.view;
        app.querySelector(`input[name="wl-view"][value="${state.view}"]`).checked = true;

        if (state.view === 'list') renderList();
        else renderCalendar();
    }

    function renderList() {
        const todayKey = date.todayKey();
        const isToday  = state.day === todayKey;
        const entries  = store.forDay(CURRENT_USER_ID, state.day);

        // Header
        ref.dayTitle.textContent    = isToday ? 'Today' : date.weekday(state.day);
        ref.daySubtitle.textContent = `${entries.length} ${entries.length === 1 ? 'task' : 'tasks'} · ${formatHours(sumHours(entries))}`;
        ref.dayLabel.textContent    = date.pretty(state.day);
        ref.nextDay.disabled        = state.day >= todayKey;   // no future days
        ref.todayBtn.hidden         = isToday;

        // Rows
        ref.rows.innerHTML = entries.map((entry, i) => `
            <tr data-id="${entry.id}" ${entry.id === state.editingId ? 'data-editing' : ''}>
                <td class="wl-idx">${i + 1}</td>
                <td>${escapeHtml(entry.task)}</td>
                <td class="wl-time-range">${timeRange(entry) || '—'}</td>
                <td class="wl-num">${formatHours(entry.hours)}</td>
                <td>
                    <div class="wl-row-actions">
                        <button type="button" class="wl-btn wl-btn--icon" data-action="edit" aria-label="Edit"><svg><use href="#i-edit"/></svg></button>
                        <button type="button" class="wl-btn wl-btn--icon" data-tone="danger" data-action="delete" aria-label="Delete"><svg><use href="#i-trash"/></svg></button>
                    </div>
                </td>
            </tr>`).join('');

        ref.total.textContent = formatHours(sumHours(entries));
        ref.table.hidden = entries.length === 0;
        ref.empty.hidden = entries.length > 0;

        // Form: add vs edit mode
        const editing = state.editingId !== null;
        ref.form.toggleAttribute('data-editing', editing);
        ref.cancel.hidden = !editing;
        ref.submit.querySelector('span').textContent = editing ? 'Save' : 'Add';
        ref.submit.querySelector('use').setAttribute('href', editing ? '#i-check' : '#i-plus');
    }

    function renderCalendar() {
        const { start, end } = picker.get();
        const entries = store.forRange(CURRENT_USER_ID, start, end);
        const byDay   = groupByDay(entries);
        const days    = Object.keys(byDay).length;

        ref.monthTitle.textContent    = date.rangeLabel(start, end);
        ref.monthSubtitle.textContent = `${formatHours(sumHours(entries))} logged on ${days} ${days === 1 ? 'day' : 'days'}`;

        WL.renderCalendar(ref.calendar, {
            start,
            end,
            byDay,
            selectedKey: state.day,
            onSelect(key) {           // clicking a day opens it in the list view
                goToDay(key);
                state.view = 'list';
                render();
            },
        });
    }

    /* ------------------------------------------------------------------
     * Form helpers
     * ------------------------------------------------------------------ */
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

    /**
     * Check the form. Returns { task, hours, start, end } or null (and shows the error).
     */
    function readForm() {
        const task  = ref.task.value.trim();
        const start = ref.start.value;     // "" or "HH:MM"
        const end   = ref.end.value;
        const hours = start && end ? hoursBetween(start, end) : parseFloat(ref.hours.value);

        if (!task) { showError('Please write a task name.'); ref.task.focus(); return null; }
        if (start && end && hours === null) { showError('End time must be after the start time.'); return null; }
        if (!(hours > 0) || hours > MAX_DAY_HOURS) { showError('Hours must be more than 0 and at most 24.'); ref.hours.focus(); return null; }

        // The whole day can't go over 24 hours (don't count the entry being edited)
        const otherHours = sumHours(store.forDay(CURRENT_USER_ID, state.day).filter((e) => e.id !== state.editingId));
        if (otherHours + hours > MAX_DAY_HOURS) {
            showError(`This day already has ${formatHours(otherHours)}. A day can't be more than 24 h.`);
            ref.hours.focus();
            return null;
        }

        showError('');
        return { task, hours: Math.round(hours * 100) / 100, start, end };
    }

    /** Change the day shown in the list. */
    function goToDay(key) {
        state.day = key;
        resetForm();
    }

    /* ------------------------------------------------------------------
     * Events
     * ------------------------------------------------------------------ */

    // Add or save
    ref.form.addEventListener('submit', (event) => {
        event.preventDefault();
        const values = readForm();
        if (!values) return;

        if (state.editingId !== null) {
            store.update(state.editingId, values);
            WL.toast('Task updated');
        } else {
            store.add(CURRENT_USER_ID, state.day, values);
            WL.toast('Task added');
        }

        resetForm();
        render();
        ref.task.focus();   // ready for the next task
    });

    ref.cancel.addEventListener('click', () => { resetForm(); render(); });

    // Escape cancels editing
    ref.form.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && state.editingId !== null) { resetForm(); render(); }
    });

    // Edit / delete buttons (one listener for all rows)
    ref.rows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;

        const id    = Number(button.closest('tr').dataset.id);
        const entry = store.forDay(CURRENT_USER_ID, state.day).find((e) => e.id === id);
        if (!entry) return;

        if (button.dataset.action === 'edit') {
            state.editingId = id;
            ref.task.value  = entry.task;
            ref.hours.value = entry.hours;
            setTime('start', entry.start || '');
            setTime('end', entry.end || '');
            updateHoursFromTimes();
            showError('');
            render();
            ref.task.focus();
        }

        if (button.dataset.action === 'delete') {
            if (!confirm(`Delete "${entry.task}"?`)) return;
            store.remove(id);
            if (state.editingId === id) resetForm();
            WL.toast('Task deleted', 'danger');
            render();
        }
    });

    // Day arrows
    ref.prevDay.addEventListener('click', () => { goToDay(date.addDays(state.day, -1)); render(); });
    ref.nextDay.addEventListener('click', () => { goToDay(date.addDays(state.day, 1)); render(); });
    ref.todayBtn.addEventListener('click', () => { goToDay(date.todayKey()); render(); });

    // List / Calendar tabs
    app.querySelectorAll('input[name="wl-view"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            state.view = radio.value;
            if (state.view === 'calendar') resetForm();
            render();
        });
    });

    render();
})();
