/**
 * Work Log — shared code for both demo pages.
 *
 * Everything lives on one global object: window.WL
 *
 *   WL.USERS, WL.CURRENT_USER_ID   demo users / who is "logged in"
 *   WL.store                       read / add / update / delete entries
 *   WL.date                        small date helpers ("2026-12-05" keys)
 *   WL.formatHours(8.5)            "8.5 h"
 *   WL.hoursBetween("09:00","11:30") 2.5  (start/end time → hours)
 *   WL.timeRange(entry)            "9:00 AM – 11:30 AM" (or "" without times)
 *   WL.renderCalendar(el, opts)    calendar(s) for a date range, with hover details
 *   WL.createRangePicker(opts)     Month / Week / Custom period filter (flatpickr)
 *   WL.toast("Saved")              little message bottom-right
 *
 * In the real plugin the store will talk to the REST API and the database
 * table. Here it saves to localStorage, so changes on page 1 also show on page 2.
 *
 * One entry looks like this (same as a database row):
 *   { id: 17, user_id: 1, date: "2026-12-05", task: "Fix login page", hours: 2.5,
 *     start: "09:00", end: "11:30" }      // start / end are optional ("" when not given)
 */
(function () {
    'use strict';

    /* ------------------------------------------------------------------
     * Settings
     * ------------------------------------------------------------------ */
    const STORAGE_KEY   = 'wl_demo_entries_v2';  // v2: entries have start / end times
    const WEEKEND_DAYS  = [5];   // 0 = Sun … 5 = Fri, 6 = Sat
    const DAILY_TARGET  = 8;     // hours; used for calendar colors only
    const MAX_DAY_HOURS = 24;
    const START_OF_WEEK = 0;     // 0 = Sunday (WordPress "Week starts on" setting later)

    const USERS = [
        { id: 1, name: 'Rakib Hasan',   team: 'Operations' },
        { id: 2, name: 'Tanvir Ahmed',  team: 'Operations' },
        { id: 3, name: 'Sabbir Rahman', team: 'Operations' },
        { id: 4, name: 'Nusrat Jahan',  team: 'Sales' },
        { id: 5, name: 'Mahmud Islam',  team: 'Sales' },
        { id: 6, name: 'Farhana Kabir', team: 'HR & Admin' },
    ];
    const CURRENT_USER_ID = 1; // page 1 shows this user's log

    /* ------------------------------------------------------------------
     * Dates — we always use "YYYY-MM-DD" strings as keys.
     * They sort and compare correctly as plain strings.
     * ------------------------------------------------------------------ */
    const pad = (n) => String(n).padStart(2, '0');

    const date = {
        toKey(d)        { return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; },
        fromKey(key)    { const [y, m, d] = key.split('-').map(Number); return new Date(y, m - 1, d); },
        today()         { const d = new Date(); d.setHours(0, 0, 0, 0); return d; },
        todayKey()      { return date.toKey(date.today()); },
        addDays(key, n) { const d = date.fromKey(key); d.setDate(d.getDate() + n); return date.toKey(d); },
        isWeekend(key)  { return WEEKEND_DAYS.includes(date.fromKey(key).getDay()); },
        monthKey(y, m)  { return `${y}-${pad(m + 1)}`; },           // "2026-12"
        daysInMonth(y, m) { return new Date(y, m + 1, 0).getDate(); },

        // "Sat, 5 Dec 2026"
        pretty(key)     { return date.fromKey(key).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }); },
        // "December 2026"
        monthName(y, m) { return new Date(y, m, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }); },
        // "Saturday"
        weekday(key)    { return date.fromKey(key).toLocaleDateString('en-GB', { weekday: 'long' }); },
        // "05 Dec"
        short(key)      { return date.fromKey(key).toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }); },

        /**
         * The whole month or week that contains `key`.
         * periodOf('month', '2026-12-05') → { start: '2026-12-01', end: '2026-12-31' }
         * periodOf('week',  '2026-12-05') → { start: '2026-11-29', end: '2026-12-05' } (week starts Sunday)
         */
        periodOf(mode, key) {
            const d = date.fromKey(key);
            if (mode === 'week') {
                const start = date.addDays(key, -((d.getDay() - START_OF_WEEK + 7) % 7));
                return { start, end: date.addDays(start, 6) };
            }
            const y = d.getFullYear(), m = d.getMonth();
            return { start: `${date.monthKey(y, m)}-01`, end: `${date.monthKey(y, m)}-${pad(date.daysInMonth(y, m))}` };
        },

        /** "December 2026" for a full month, otherwise "1 Dec – 15 Dec 2026". */
        rangeLabel(start, end) {
            const month = date.periodOf('month', start);
            if (month.start === start && month.end === end) {
                const d = date.fromKey(start);
                return date.monthName(d.getFullYear(), d.getMonth());
            }
            const f = (key, year) => date.fromKey(key).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', ...(year ? { year: 'numeric' } : {}) });
            return start === end ? f(start, true) : `${f(start, start.slice(0, 4) !== end.slice(0, 4))} – ${f(end, true)}`;
        },
    };

    /* ------------------------------------------------------------------
     * Formatting
     * ------------------------------------------------------------------ */
    // 8 → "8 h", 2.5 → "2.5 h", 1.25 → "1.25 h"
    function formatHours(h) {
        return `${Math.round(h * 100) / 100} h`;
    }

    // Never put user text into innerHTML without this.
    /**
     * Hours between two "HH:MM" times, rounded to 2 decimals.
     * hoursBetween("09:00", "11:30") → 2.5
     * Returns null when a time is missing or the end is not after the start.
     */
    function hoursBetween(start, end) {
        if (!start || !end) return null;
        const toMinutes = (t) => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
        const minutes = toMinutes(end) - toMinutes(start);
        return minutes > 0 ? Math.round((minutes / 60) * 100) / 100 : null;
    }

    // "14:05" → "2:05 PM"
    function formatTime(t) {
        if (!t) return '';
        const [h, m] = t.split(':').map(Number);
        return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`;
    }

    // "9:00 AM – 11:30 AM", "From 9:00 AM", "Until 5:00 PM" or ""
    function timeRange(entry) {
        if (entry.start && entry.end) return `${formatTime(entry.start)} – ${formatTime(entry.end)}`;
        if (entry.start) return `From ${formatTime(entry.start)}`;
        if (entry.end) return `Until ${formatTime(entry.end)}`;
        return '';
    }

    function escapeHtml(text) {
        return String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function initials(name) {
        return name.split(' ').map((p) => p[0]).join('').slice(0, 2).toUpperCase();
    }

    // Sum hours per day: { "2026-12-05": 8, "2026-12-02": 8.5 }
    function totalsByDay(entries) {
        return entries.reduce((acc, e) => {
            acc[e.date] = (acc[e.date] || 0) + e.hours;
            return acc;
        }, {});
    }

    const sumHours = (entries) => entries.reduce((s, e) => s + e.hours, 0);

    // Group entries per day: { "2026-12-05": [entry, entry], … }
    function groupByDay(entries) {
        return entries.reduce((acc, e) => {
            (acc[e.date] = acc[e.date] || []).push(e);
            return acc;
        }, {});
    }

    /* ------------------------------------------------------------------
     * Store (localStorage now, REST API later)
     * ------------------------------------------------------------------ */
    let cache = null;

    function readAll() {
        if (cache) return cache;
        try { cache = JSON.parse(localStorage.getItem(STORAGE_KEY)); } catch (e) { cache = null; }
        if (!Array.isArray(cache)) { cache = makeDemoData(); writeAll(cache); }
        return cache;
    }

    function writeAll(list) {
        cache = list;
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(list)); } catch (e) { /* private mode: keep in memory */ }
    }

    const byId = (a, b) => a.id - b.id;

    const store = {
        /** All entries of one user on one day, oldest first. */
        forDay(userId, dayKey) {
            return readAll().filter((e) => e.user_id === userId && e.date === dayKey).sort(byId);
        },

        /** All entries of one user in one month (m = 0…11). */
        forMonth(userId, y, m) {
            const prefix = date.monthKey(y, m);
            return readAll().filter((e) => e.user_id === userId && e.date.startsWith(prefix)).sort(byId);
        },

        /** All entries of one user from `start` to `end` (both "YYYY-MM-DD", inclusive). */
        forRange(userId, start, end) {
            return readAll().filter((e) => e.user_id === userId && e.date >= start && e.date <= end).sort(byId);
        },

        /** fields = { task, hours, start, end } */
        add(userId, dayKey, fields) {
            const list = readAll();
            const id = list.reduce((max, e) => Math.max(max, e.id), 0) + 1;
            const entry = { id, user_id: userId, date: dayKey, start: '', end: '', ...fields };
            writeAll([...list, entry]);
            return entry;
        },

        update(id, fields) {
            writeAll(readAll().map((e) => (e.id === id ? { ...e, ...fields } : e)));
        },

        remove(id) {
            writeAll(readAll().filter((e) => e.id !== id));
        },

        reset() {
            writeAll(makeDemoData());
        },
    };

    /* ------------------------------------------------------------------
     * Demo data: ~45 days of logs for every user, the same each time
     * (seeded random), with a few missed days.
     * ------------------------------------------------------------------ */
    function makeDemoData() {
        let seed = 7;
        const rand = () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; };
        const pick = (arr) => arr[Math.floor(rand() * arr.length)];

        const TASKS = [
            'Daily stand-up meeting', 'Team report export API', 'Order list filter bug',
            'Nordic Shop homepage fixes', 'Attendance calendar design', 'Client support call',
            'Code review', 'Shift roster CSV import', 'Monthly report PDF layout',
            'Update product images', 'Write documentation', 'Testing new release',
            'Meeting with team lead', 'Fix checkout page on mobile', 'Reply to client emails',
        ];
        const SIZES = [0.5, 1, 1, 1.5, 2, 2, 2.5, 3];

        const list = [];
        let id = 1;
        const todayKey = date.todayKey();

        USERS.forEach((user) => {
            for (let back = 45; back >= 0; back--) {
                const key = date.addDays(todayKey, -back);
                if (date.isWeekend(key)) continue;
                if (back > 0 && rand() < 0.08) continue;           // a missed day
                if (back === 0 && user.id !== CURRENT_USER_ID && rand() < 0.4) continue; // not logged yet today

                const target = back === 0 ? 3 + rand() * 2 : 7.5 + rand() * 2;
                const withTimes = rand() < 0.7;     // most days have start / end times
                let clock = 9 * 60;                 // the day starts at 09:00 (minutes)
                let total = 0;
                while (total < target) {
                    const hours = Math.min(pick(SIZES), Math.ceil((target - total) * 2) / 2);
                    const hhmm  = (min) => `${pad(Math.floor(min / 60))}:${pad(min % 60)}`;
                    const entry = { id: id++, user_id: user.id, date: key, task: pick(TASKS), hours, start: '', end: '' };
                    if (withTimes) {
                        entry.start = hhmm(clock);
                        entry.end   = hhmm(clock + hours * 60);
                    }
                    list.push(entry);
                    clock += hours * 60;
                    total += hours;
                }
            }
        });
        return list;
    }

    /* ------------------------------------------------------------------
     * Calendar
     *
     *   WL.renderCalendar(element, {
     *       start: "2026-12-01", end: "2026-12-31",  // range to show
     *       byDay: { "2026-12-05": [entry, …], … },  // WL.groupByDay(entries)
     *       selectedKey: "2026-12-05",               // optional, outlined
     *       onSelect(key) { … }                      // a day was clicked
     *   });
     *
     * One calendar card is drawn per month the range touches (two per row).
     * Days outside the range are faded. Hovering a day with work shows a popover with its tasks.
     *
     * Each day gets data-state:
     *   full (>= 8h) · low (< 8h) · missing (past work day, 0h) · weekend
     *   future · empty (today, nothing yet) · out (outside the range) · pad (grid filler)
     * ------------------------------------------------------------------ */
    const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    function dayState(key, hours, todayKey) {
        if (key > todayKey) return 'future';
        if (hours > 0) return hours >= DAILY_TARGET ? 'full' : 'low';
        if (date.isWeekend(key)) return 'weekend';
        if (key === todayKey) return 'empty';
        return 'missing';
    }

    const STATE_LABEL = { weekend: 'Weekend', missing: 'No log', empty: '', future: '', out: '' };

    /** Hover popover: the day's tasks and total (same idea as Attend Tech's .at-calendar__details). */
    function detailsHtml(key, entries) {
        const items = entries.map((e) => `
            <span class="wl-calendar__details-row">
                <span>${escapeHtml(e.task)}${e.start || e.end ? `<small>${timeRange(e)}</small>` : ''}</span>
                <b>${formatHours(e.hours)}</b>
            </span>`).join('');
        return `
            <span class="wl-calendar__details" role="tooltip">
                <span class="wl-calendar__details-title">${date.pretty(key)} · ${formatHours(sumHours(entries))}</span>
                ${items}
            </span>`;
    }

    function monthHtml(year, month, { start, end, byDay, selectedKey }) {
        const todayKey = date.todayKey();
        const offset   = (new Date(year, month, 1).getDay() - START_OF_WEEK + 7) % 7;
        const dayCount = date.daysInMonth(year, month);
        const padCell  = '<span class="wl-calendar__day" data-state="pad"></span>';
        const cells    = [];
        let monthHours = 0;

        for (let i = 0; i < offset; i++) cells.push(padCell);

        for (let day = 1; day <= dayCount; day++) {
            const key     = `${date.monthKey(year, month)}-${pad(day)}`;
            const inRange = key >= start && key <= end;
            const entries = inRange ? (byDay[key] || []) : [];
            const hours   = sumHours(entries);
            const state   = inRange ? dayState(key, hours, todayKey) : 'out';
            const value   = hours > 0 ? formatHours(hours) : STATE_LABEL[state];
            monthHours   += hours;

            // Past days in the range are buttons (clickable); others are plain boxes
            const clickable = inRange && state !== 'future';
            const tag = clickable ? 'button' : 'span';

            cells.push(`
                <${tag} ${clickable ? 'type="button"' : ''} class="wl-calendar__day" style="--i:${day}"
                    data-key="${key}" data-state="${state}"
                    ${key === todayKey ? 'data-today' : ''}
                    ${key === selectedKey ? 'aria-pressed="true"' : ''}
                    aria-label="${date.pretty(key)}${hours ? ', ' + formatHours(hours) : ''}">
                    <span class="wl-calendar__date">${day}</span>
                    <span class="wl-calendar__value">${value}</span>
                    ${entries.length ? detailsHtml(key, entries) : ''}
                </${tag}>`);
        }

        while (cells.length % 7) cells.push(padCell);

        return `
            <div class="wl-calendar">
                <div class="wl-calendar__head">
                    <span class="wl-calendar__month">${date.monthName(year, month)}</span>
                    <span class="wl-calendar__sum">${monthHours ? formatHours(monthHours) : ''}</span>
                </div>
                <div class="wl-calendar__weekdays">${WEEKDAYS.map((_, i) => `<div>${WEEKDAYS[(i + START_OF_WEEK) % 7]}</div>`).join('')}</div>
                <div class="wl-calendar__days">${cells.join('')}</div>
            </div>`;
    }

    function renderCalendar(el, opts) {
        const months = [];
        let d = date.fromKey(opts.start);
        d = new Date(d.getFullYear(), d.getMonth(), 1);
        const last = date.fromKey(opts.end);

        while (d <= last) {
            months.push(monthHtml(d.getFullYear(), d.getMonth(), opts));
            d = new Date(d.getFullYear(), d.getMonth() + 1, 1);
        }

        el.innerHTML = months.join('');   // el is the .wl-calendars grid (2 per row)

        // One click handler for the whole calendar (replaced on every render)
        el.onclick = (event) => {
            const button = event.target.closest('button.wl-calendar__day');
            if (button) opts.onSelect(button.dataset.key);
        };
    }

    /* ------------------------------------------------------------------
     * Period filter — same behaviour as Attend Tech:
     *
     *   [ Month ▾ ]  ‹ [ 2026-12-01 to 2026-12-31 ] ›
     *
     *   Month / Week — the date field is locked, the arrows move one period.
     *   Custom       — no arrows; clicking the field opens flatpickr (range mode).
     *
     *   const picker = WL.createRangePicker({
     *       root: element,                       // holds the [data-range="…"] controls
     *       onChange({ start, end }) { … },      // called when the range changes
     *   });
     *   picker.get()  → { start, end }
     *
     * Uses window.flatpickr (from the theme). Without it, "Custom" is disabled.
     * ------------------------------------------------------------------ */
    function createRangePicker({ root, onChange }) {
        const select = root.querySelector('[data-range="mode"]');
        const input  = root.querySelector('[data-range="input"]');
        const prev   = root.querySelector('[data-range="prev"]');
        const next   = root.querySelector('[data-range="next"]');
        const todayKey = date.todayKey();

        let mode  = 'month';
        let range = date.periodOf('month', todayKey);
        let picker = null;

        if (typeof window.flatpickr === 'function') {
            picker = window.flatpickr(input, {
                mode: 'range',
                dateFormat: 'Y-m-d',
                clickOpens: false,           // only opens in Custom mode
                defaultDate: [range.start, range.end],
                locale: { rangeSeparator: ' to ' },
                onClose(selected, _str, fp) {
                    if (mode !== 'custom') return;
                    if (!selected.length) { fp.setDate([range.start, range.end], false); return; } // cleared → keep
                    const start = fp.formatDate(selected[0], 'Y-m-d');
                    const end   = fp.formatDate(selected[selected.length - 1], 'Y-m-d');
                    setRange(start, end);    // one day picked → start = end
                },
            });
        } else {
            console.warn('[Work Log] flatpickr is not loaded; custom ranges are not available.');
            select.querySelector('option[value="custom"]').disabled = true;
        }

        function setRange(start, end, notify = true) {
            const changed = start !== range.start || end !== range.end;
            range = { start, end };
            if (picker) picker.setDate([start, end], false);
            else input.value = `${start} to ${end}`;

            // Can't move into a period that starts after today
            next.disabled = mode === 'custom' || date.periodOf(mode, date.addDays(end, 1)).start > todayKey;

            if (changed && notify) onChange({ ...range });
        }

        function applyMode() {
            const locked = mode !== 'custom';
            prev.hidden = next.hidden = !locked;
            input.dataset.locked = locked ? 'true' : 'false';
            if (picker) picker.set('clickOpens', !locked);
        }

        select.addEventListener('change', () => {
            mode = select.value;
            applyMode();
            if (mode === 'custom') {        // keep the range, let the user pick a new one
                setRange(range.start, range.end, false);
                if (picker) picker.open();
                return;
            }
            const p = date.periodOf(mode, todayKey); // Month / Week that holds today
            setRange(p.start, p.end);
        });

        prev.addEventListener('click', () => { const p = date.periodOf(mode, date.addDays(range.start, -1)); setRange(p.start, p.end); });
        next.addEventListener('click', () => { const p = date.periodOf(mode, date.addDays(range.end, 1)); setRange(p.start, p.end); });

        applyMode();
        setRange(range.start, range.end, false);

        return { get: () => ({ ...range }) };
    }
    /* ------------------------------------------------------------------
     * Toast
     * ------------------------------------------------------------------ */
    let toastTimer;
    function toast(message, tone) {
        let el = document.querySelector('.wl-toast');
        if (!el) {
            el = document.createElement('div');
            el.className = 'wl-toast';
            el.setAttribute('role', 'status');
            document.body.appendChild(el);
        }
        el.textContent = message;
        el.dataset.tone = tone || '';
        el.setAttribute('data-show', '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.removeAttribute('data-show'), 2200);
    }

    /* "Reset demo data" link in the demo nav */
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-wl-reset]')) {
            store.reset();
            location.reload();
        }
    });

    window.WL = {
        USERS, CURRENT_USER_ID, DAILY_TARGET, MAX_DAY_HOURS,
        date, store, formatHours, hoursBetween, formatTime, timeRange, escapeHtml, initials, totalsByDay, groupByDay, sumHours,
        renderCalendar, createRangePicker, toast,
    };
})();
