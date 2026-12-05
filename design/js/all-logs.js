/**
 * Work Log — Page 2: All Work Logs (admin)
 *
 * What this file does:
 *   1. People list (left) — search, click to pick a person. Shows each person's hours in the range.
 *   2. Period filter      — Month / Week / Custom range (flatpickr) for everything on the page.
 *   3. List view          — one row per day: the tasks and the day total.
 *   4. Calendar view      — hours per day; hover a day for its tasks, click it to show them below.
 *   5. Export CSV         — downloads the picked person's range (Date, Start, End, Task, Hours).
 *
 * Same pattern as my-log.js: change `state`, then call render().
 * Needs js/common.js first (window.WL).
 */
(function () {
    'use strict';

    const app = document.querySelector('[data-wl="all-logs"]');
    if (!app) return;

    const { store, date, formatHours, timeRange, escapeHtml, initials, groupByDay, sumHours, USERS } = WL;

    const ref = {};
    app.querySelectorAll('[data-ref]').forEach((el) => { ref[el.dataset.ref] = el; });

    /* ------------------------------------------------------------------
     * State
     * ------------------------------------------------------------------ */
    const state = {
        userId: USERS[0].id,      // picked person
        view: 'list',             // 'list' | 'calendar'
        search: '',
        selectedDay: null,        // day clicked in the calendar
    };

    const currentUser = () => USERS.find((u) => u.id === state.userId);

    // Date range for the whole page. picker.get() → { start, end }
    const picker = WL.createRangePicker({
        root: ref.range,
        onChange() { state.selectedDay = null; render(); },
    });

    /* ------------------------------------------------------------------
     * Render
     * ------------------------------------------------------------------ */
    function render() {
        app.dataset.view = state.view;
        app.querySelector(`input[name="wl-view"][value="${state.view}"]`).checked = true;

        const { start, end } = picker.get();
        const entries = store.forRange(state.userId, start, end);

        renderPeople();
        renderHeader(entries);
        if (state.view === 'list') renderDays(entries);
        else renderCalendar(entries);
    }

    function renderPeople() {
        const query  = state.search.toLowerCase();
        const people = USERS.filter((u) => u.name.toLowerCase().includes(query) || u.team.toLowerCase().includes(query));

        const { start, end } = picker.get();
        ref.peopleTitle.textContent = `Hours · ${date.rangeLabel(start, end)}`;

        if (!people.length) {
            ref.people.innerHTML = '<li class="wl-detail__hint">No one found.</li>';
            return;
        }

        ref.people.innerHTML = people.map((user) => {
            const hours = sumHours(store.forRange(user.id, start, end));
            return `
                <li class="wl-person" role="option" tabindex="0" data-user="${user.id}" aria-selected="${user.id === state.userId}">
                    <div class="wl-profile">
                        <span class="wl-profile__avatar">${initials(user.name)}</span>
                        <div><div class="wl-profile__name">${escapeHtml(user.name)}</div><div class="wl-profile__meta">${escapeHtml(user.team)}</div></div>
                    </div>
                    <span class="wl-person__hours" ${hours ? '' : 'data-empty'}>${formatHours(hours)}</span>
                </li>`;
        }).join('');
    }

    function renderHeader(entries) {
        const user = currentUser();
        const days = Object.keys(groupByDay(entries)).length;
        const total = sumHours(entries);

        ref.avatar.textContent = initials(user.name);
        ref.name.textContent   = user.name;
        ref.team.textContent   = user.team;


        ref.statTotal.textContent = formatHours(total);
        ref.statDays.textContent  = days;
        ref.statAvg.textContent   = formatHours(days ? total / days : 0);
    }

    /** List view: every day of the range up to today, newest first. */
    function renderDays(entries) {
        const todayKey = date.todayKey();
        const { start, end } = picker.get();
        const last = end < todayKey ? end : todayKey;                   // skip future days
        const rows = [];

        for (let key = last; key >= start; key = date.addDays(key, -1)) {
            const dayEntries = entries.filter((e) => e.date === key);
            const dateCell   = `<td><div class="wl-day"><b>${date.short(key)}</b><span>${date.weekday(key)}</span></div></td>`;

            if (dayEntries.length) {
                const tasks = dayEntries.map((e) => `<li><span>${escapeHtml(e.task)}${timeRange(e) ? `<small>${timeRange(e)}</small>` : ''}</span><span>${formatHours(e.hours)}</span></li>`).join('');
                rows.push(`<tr>${dateCell}<td><ul class="wl-tasks">${tasks}</ul></td><td class="wl-num">${formatHours(sumHours(dayEntries))}</td></tr>`);
            } else if (date.isWeekend(key)) {
                rows.push(`<tr data-row-state="weekend">${dateCell}<td>Weekend</td><td class="wl-num">—</td></tr>`);
            } else if (key === todayKey) {
                rows.push(`<tr>${dateCell}<td class="wl-detail__hint" style="text-align:left;padding:12px 16px">Nothing logged yet today</td><td class="wl-num">0 h</td></tr>`);
            } else {
                rows.push(`<tr data-row-state="missing">${dateCell}<td><span class="wl-missing">Not logged</span></td><td class="wl-num">0 h</td></tr>`);
            }
        }

        ref.days.innerHTML = rows.join('') || '<tr><td colspan="3" class="wl-detail__hint">No days to show.</td></tr>';
        ref.listTotal.textContent = formatHours(sumHours(entries));
    }

    /** Calendar view: month grid + the clicked day's tasks. */
    function renderCalendar(entries) {
        const { start, end } = picker.get();
        WL.renderCalendar(ref.calendar, {
            start,
            end,
            byDay: groupByDay(entries),
            selectedKey: state.selectedDay,
            onSelect(key) {
                state.selectedDay = key;
                render();
            },
        });

        // Day detail
        const key = state.selectedDay;
        if (!key || key < start || key > end) {
            ref.detailTitle.textContent    = 'Pick a day';
            ref.detailSubtitle.textContent = '';
            ref.detail.innerHTML = '<div class="wl-detail__hint">Click a day in the calendar to see its tasks.</div>';
            return;
        }

        const dayEntries = entries.filter((e) => e.date === key);
        ref.detailTitle.textContent    = date.pretty(key);
        ref.detailSubtitle.textContent = `${dayEntries.length} ${dayEntries.length === 1 ? 'task' : 'tasks'} · ${formatHours(sumHours(dayEntries))}`;

        if (!dayEntries.length) {
            ref.detail.innerHTML = `<div class="wl-detail__hint">${date.isWeekend(key) ? 'Weekend.' : 'Nothing logged on this day.'}</div>`;
            return;
        }

        ref.detail.innerHTML = `
            <table class="wl-table">
                <thead><tr><th class="wl-idx">#</th><th>Task</th><th>Time</th><th class="wl-num">Hours</th></tr></thead>
                <tbody>${dayEntries.map((e, i) => `<tr><td class="wl-idx">${i + 1}</td><td>${escapeHtml(e.task)}</td><td class="wl-time-range">${timeRange(e) || '—'}</td><td class="wl-num">${formatHours(e.hours)}</td></tr>`).join('')}</tbody>
                <tfoot><tr><td></td><td>Total</td><td></td><td class="wl-num">${formatHours(sumHours(dayEntries))}</td></tr></tfoot>
            </table>`;
    }

    /* ------------------------------------------------------------------
     * CSV export
     * ------------------------------------------------------------------ */
    function exportCsv() {
        const user    = currentUser();
        const { start, end } = picker.get();
        const entries = store.forRange(state.userId, start, end)
            .sort((a, b) => a.date.localeCompare(b.date) || a.id - b.id);

        if (!entries.length) { WL.toast('Nothing to export for this range', 'danger'); return; }

        const cell  = (v) => `"${String(v).replace(/"/g, '""')}"`;   // quote every cell
        const lines = [['Date', 'Start', 'End', 'Task', 'Hours'], ...entries.map((e) => [e.date, e.start || '', e.end || '', e.task, e.hours])];
        const csv   = lines.map((row) => row.map(cell).join(',')).join('\r\n');

        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        link.download = `worklog-${user.name.toLowerCase().replace(/\s+/g, '-')}-${start}_${end}.csv`;
        link.click();
        URL.revokeObjectURL(link.href);
        WL.toast(`Exported ${entries.length} tasks`);
    }

    /* ------------------------------------------------------------------
     * Events
     * ------------------------------------------------------------------ */
    function pickPerson(item) {
        if (!item) return;
        state.userId = Number(item.dataset.user);
        state.selectedDay = null;
        render();
    }

    ref.people.addEventListener('click', (event) => pickPerson(event.target.closest('[data-user]')));
    ref.people.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); pickPerson(event.target.closest('[data-user]')); }
    });

    ref.search.addEventListener('input', () => {
        state.search = ref.search.value.trim();
        renderPeople();
    });

    app.querySelectorAll('input[name="wl-view"]').forEach((radio) => {
        radio.addEventListener('change', () => { state.view = radio.value; render(); });
    });

    ref.export.addEventListener('click', exportCsv);

    render();
})();
