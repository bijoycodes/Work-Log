/**
 * Work Log — shared code for [worklog_my_log] and [worklog_all_logs].
 *
 * Everything lives on one global object: window.WorkLog
 *
 *   WorkLog.config                 settings from PHP (window.worklogConfig, see includes/Assets.php)
 *   WorkLog.api                    REST API calls (entries, people, off-days)
 *   WorkLog.date                   date helpers ("2026-12-05" keys)
 *   WorkLog.formatHours(8.5)       "8.5 h"
 *   WorkLog.hoursBetween("09:00","11:30")  2.5
 *   WorkLog.timeRange(entry)       "9:00 AM – 11:30 AM" (or "")
 *   WorkLog.renderCalendar(el, opts)  calendars for a range, with hover details
 *   WorkLog.createRangePicker(opts)   Month / Week / Custom filter (flatpickr)
 *   WorkLog.icon("edit")           inline SVG
 *   WorkLog.toast("Saved")         little message bottom-right
 *   WorkLog.boot(type, init)       runs init(root) for every [data-wl="type"]
 *                                  (page load + Elementor editor)
 *
 * One entry (REST /entries):
 *   { id: 17, user_id: 1, date: "2026-12-05", task: "Fix login page", hours: 2.5,
 *     start: "09:00", end: "11:30" }     // start / end are "" when not given
 *
 * Days off (REST /off-days, from Attend Tech):
 *   { "2026-12-04": "weekend", "2026-12-16": "holiday" }   // {} without Attend Tech
 */
(function () {
    'use strict';

    const { __, _n, sprintf } = window.wp.i18n;

    const config = Object.assign({
        restUrl: '/wp-json/worklog/v1/',
        nonce: '',
        userId: 0,
        today: '',
        startOfWeek: 0,
        time24: false,
        locale: 'en-US',
        dailyTarget: 8,
        maxDayHours: 24,
        attendTech: false,
    }, window.worklogConfig || {});

    /* ------------------------------------------------------------------
     * REST API
     * ------------------------------------------------------------------ */
    function request(path, { method = 'GET', query = null, body = null } = {}) {
        const url = new URL(config.restUrl + path, window.location.href);
        if (query) Object.keys(query).forEach((key) => url.searchParams.set(key, query[key]));

        // PATCH / DELETE are sent as POST + _method (some servers block them).
        if (method !== 'GET' && method !== 'POST') {
            url.searchParams.set('_method', method);
            method = 'POST';
        }

        return fetch(url.toString(), {
            method,
            credentials: 'same-origin',
            headers: { 'X-WP-Nonce': config.nonce, 'Content-Type': 'application/json', Accept: 'application/json' },
            body: body ? JSON.stringify(body) : undefined,
        }).then((res) => res.json().catch(() => null).then((data) => {
            if (!res.ok) {
                const error = new Error((data && data.message) || __('Something went wrong. Please try again.', 'worklog'));
                error.code = data && data.code;
                error.status = res.status;
                throw error;
            }
            return data;
        }));
    }

    const api = {
        /** Entries of a user in a range. userId 0 = me. */
        entries(userId, start, end) {
            const query = { after: start, before: end };
            if (userId) query.user_id = userId;
            return request('entries', { query }).then((list) => (list || []).map(normalize));
        },

        /** fields = { date, task, hours, start, end } */
        create(fields)    { return request('entries', { method: 'POST', body: fields }).then(normalize); },
        update(id, fields) { return request(`entries/${id}`, { method: 'PATCH', body: fields }).then(normalize); },
        remove(id)        { return request(`entries/${id}`, { method: 'DELETE' }); },

        /** Everyone + their hours in the range (needs worklog_view_all). */
        people(start, end) { return request('people', { query: { after: start, before: end } }); },

        /** Weekends / holidays. Without Attend Tech: {} (no request is made). */
        offDays(userId, start, end) {
            if (!config.attendTech) return Promise.resolve({});
            const query = { after: start, before: end };
            if (userId) query.user_id = userId;
            return request('off-days', { query }).catch(() => ({})); // never break the screen
        },
    };

    function normalize(e) {
        return { ...e, id: Number(e.id), user_id: Number(e.user_id), hours: Number(e.hours) || 0, start: e.start || '', end: e.end || '' };
    }

    /* ------------------------------------------------------------------
     * Dates — "YYYY-MM-DD" strings as keys (they sort as plain strings).
     * "Today" comes from the site's timezone (config.today).
     * ------------------------------------------------------------------ */
    const pad = (n) => String(n).padStart(2, '0');

    // The user's locale, or en-US when the browser doesn't know it.
    const LOCALE = (() => {
        try { new Date().toLocaleDateString(config.locale); return config.locale; } catch (e) { return 'en-US'; }
    })();
    const fmt = (key, options) => date.fromKey(key).toLocaleDateString(LOCALE, options);

    const date = {
        toKey(d)        { return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; },
        fromKey(key)    { const [y, m, d] = key.split('-').map(Number); return new Date(y, m - 1, d); },
        todayKey()      { return config.today || date.toKey(new Date()); },
        addDays(key, n) { const d = date.fromKey(key); d.setDate(d.getDate() + n); return date.toKey(d); },
        monthKey(y, m)  { return `${y}-${pad(m + 1)}`; },
        daysInMonth(y, m) { return new Date(y, m + 1, 0).getDate(); },

        pretty(key)     { return fmt(key, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }); }, // Sat, 5 Dec 2026
        monthName(y, m) { return new Date(y, m, 1).toLocaleDateString(LOCALE, { month: 'long', year: 'numeric' }); }, // December 2026
        weekday(key)    { return fmt(key, { weekday: 'long' }); },                                                // Saturday
        short(key)      { return fmt(key, { day: '2-digit', month: 'short' }); },                                 // 05 Dec

        /** Short weekday names, starting at the site's first day of the week. */
        weekdayNames() {
            const sunday = new Date(2023, 0, 1); // a Sunday
            return Array.from({ length: 7 }, (_, i) => {
                const d = new Date(sunday);
                d.setDate(1 + ((i + config.startOfWeek) % 7));
                return d.toLocaleDateString(LOCALE, { weekday: 'short' });
            });
        },

        /**
         * The whole month or week that holds `key`.
         * periodOf('month', '2026-12-05') → { start: '2026-12-01', end: '2026-12-31' }
         */
        periodOf(mode, key) {
            if (mode === 'day') return { start: key, end: key };
            const d = date.fromKey(key);
            if (mode === 'week') {
                const start = date.addDays(key, -((d.getDay() - config.startOfWeek + 7) % 7));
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
            const f = (key, year) => fmt(key, { day: 'numeric', month: 'short', ...(year ? { year: 'numeric' } : {}) });
            return start === end ? f(start, true) : `${f(start, start.slice(0, 4) !== end.slice(0, 4))} – ${f(end, true)}`;
        },
    };

    /* ------------------------------------------------------------------
     * Formatting
     * ------------------------------------------------------------------ */
    function formatHours(h) {
        /* translators: %s: number of hours, e.g. 2.5 */
        return sprintf(__('%s h', 'worklog'), String(Math.round(h * 100) / 100));
    }

    /** Hours between two "HH:MM" times (2 decimals), or null if missing / end not after start. */
    function hoursBetween(start, end) {
        if (!start || !end) return null;
        const toMinutes = (t) => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
        const minutes = toMinutes(end) - toMinutes(start);
        return minutes > 0 ? Math.round((minutes / 60) * 100) / 100 : null;
    }

    /** "14:05" → "2:05 PM" (or "14:05" when the site uses a 24-hour clock). */
    function formatTime(t) {
        if (!t) return '';
        const [h, m] = t.split(':').map(Number);
        if (config.time24) return `${pad(h)}:${pad(m)}`;
        return `${h % 12 || 12}:${pad(m)} ${h < 12 ? 'AM' : 'PM'}`;
    }

    function timeRange(entry) {
        if (entry.start && entry.end) return `${formatTime(entry.start)} – ${formatTime(entry.end)}`;
        /* translators: %s: a time, e.g. 9:00 AM */
        if (entry.start) return sprintf(__('From %s', 'worklog'), formatTime(entry.start));
        /* translators: %s: a time, e.g. 5:00 PM */
        if (entry.end) return sprintf(__('Until %s', 'worklog'), formatTime(entry.end));
        return '';
    }

    /** Never put user text into innerHTML without this. */
    function escapeHtml(text) {
        return String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function initials(name) {
        return String(name || '?').trim().split(/\s+/).map((p) => p[0]).join('').slice(0, 2).toUpperCase();
    }

    /**
     * Avatar: the photo when there is one, the initials underneath (shown
     * when there is no photo or it fails to load).
     */
    function avatarInner(name, url) {
        const img = url ? `<img src="${escapeHtml(url)}" alt="" loading="lazy" referrerpolicy="no-referrer">` : '';
        return `${img}<span>${escapeHtml(initials(name))}</span>`;
    }

    // A photo that can't load (e.g. no Gravatar) is removed → initials show.
    document.addEventListener('error', (event) => {
        const img = event.target;
        if (img && img.tagName === 'IMG' && img.parentElement && img.parentElement.classList.contains('wl-profile__avatar')) img.remove();
    }, true);

    const sumHours = (entries) => entries.reduce((s, e) => s + e.hours, 0);

    /** { "2026-12-05": [entry, entry], … } */
    function groupByDay(entries) {
        return entries.reduce((acc, e) => {
            (acc[e.date] = acc[e.date] || []).push(e);
            return acc;
        }, {});
    }

    const tasksLabel = (n) => sprintf(_n('%d task', '%d tasks', n, 'worklog'), n);
    const daysLabel  = (n) => sprintf(_n('%d day', '%d days', n, 'worklog'), n);

    /* ------------------------------------------------------------------
     * Icons (same set as includes/Icons.php)
     * ------------------------------------------------------------------ */
    const ICONS = {
        plus: '<path d="M12 5v14M5 12h14"/>',
        check: '<path d="M20 6 9 17l-5-5"/>',
        edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        trash: '<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
    };

    function icon(name) {
        return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name] || ''}</svg>`;
    }

    /* ------------------------------------------------------------------
     * Calendar
     *
     *   WorkLog.renderCalendar(element, {
     *       start, end,            // range to show ("YYYY-MM-DD")
     *       byDay,                 // groupByDay(entries)
     *       offDays,               // { key: 'weekend' | 'holiday' } (may be {})
     *       selectedKey,           // optional, outlined
     *       onSelect(key) { … }    // a day was clicked
     *   });
     *
     * One card per month the range touches (two per row). Day states:
     *   full (>= daily target) · low · missing (past work day, 0 h)
     *   weekend · holiday · future · empty (today, nothing yet) · out · pad
     * ------------------------------------------------------------------ */
    function dayState(key, hours, todayKey, off) {
        if (key > todayKey) return off || 'future';
        if (hours > 0) return hours >= config.dailyTarget ? 'full' : 'low';
        if (off) return off;
        if (key === todayKey) return 'empty';
        return 'missing';
    }

    function stateLabel(state) {
        if (state === 'weekend') return __('Weekend', 'worklog');
        if (state === 'holiday') return __('Holiday', 'worklog');
        if (state === 'missing') return __('No log', 'worklog');
        return '';
    }

    function detailsHtml(key, entries) {
        const items = entries.map((e) => `
            <span class="wl-calendar__details-row">
                <span>${escapeHtml(e.task)}${e.start || e.end ? `<small>${escapeHtml(timeRange(e))}</small>` : ''}</span>
                <b>${formatHours(e.hours)}</b>
            </span>`).join('');
        return `
            <span class="wl-calendar__details" role="tooltip">
                <span class="wl-calendar__details-title">${escapeHtml(date.pretty(key))} · ${formatHours(sumHours(entries))}</span>
                ${items}
            </span>`;
    }

    function monthHtml(year, month, { start, end, byDay, offDays, selectedKey }) {
        const todayKey = date.todayKey();
        const offset   = (new Date(year, month, 1).getDay() - config.startOfWeek + 7) % 7;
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
            const state   = inRange ? dayState(key, hours, todayKey, (offDays || {})[key]) : 'out';
            const value   = hours > 0 ? formatHours(hours) : stateLabel(state);
            monthHours   += hours;

            // Past days in the range are buttons; future / outside days are plain boxes
            const clickable = inRange && key <= todayKey;
            const tag = clickable ? 'button' : 'span';
            const label = date.pretty(key) + (hours ? `, ${formatHours(hours)}` : (value ? `, ${value}` : ''));

            cells.push(`
                <${tag} ${clickable ? 'type="button"' : ''} class="wl-calendar__day" style="--i:${day}"
                    data-key="${key}" data-state="${state}"
                    ${key === todayKey ? 'data-today' : ''}
                    ${clickable && key === selectedKey ? 'aria-pressed="true"' : ''}
                    aria-label="${escapeHtml(label)}">
                    <span class="wl-calendar__date">${day}</span>
                    <span class="wl-calendar__value">${escapeHtml(value)}</span>
                    ${entries.length ? detailsHtml(key, entries) : ''}
                </${tag}>`);
        }

        while (cells.length % 7) cells.push(padCell);

        return `
            <div class="wl-calendar">
                <div class="wl-calendar__head">
                    <span class="wl-calendar__month">${escapeHtml(date.monthName(year, month))}</span>
                    <span class="wl-calendar__sum">${monthHours ? formatHours(monthHours) : ''}</span>
                </div>
                <div class="wl-calendar__weekdays">${date.weekdayNames().map((n) => `<div>${escapeHtml(n)}</div>`).join('')}</div>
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

        el.innerHTML = months.join('');

        // One click handler for the whole calendar (replaced on every render)
        el.onclick = (event) => {
            const button = event.target.closest('button.wl-calendar__day');
            if (button && opts.onSelect) opts.onSelect(button.dataset.key);
        };
    }

    /* ------------------------------------------------------------------
     * Period filter — same behaviour as Attend Tech:
     *
     *   [ Month ▾ ]  ‹ [ 2026-12-01 to 2026-12-31 ] ›
     *
     *   Day          — arrows move one day; the field opens flatpickr to pick a day.
     *   Month / Week — the field is locked, the arrows move one period.
     *   Custom       — no arrows; the field opens flatpickr (range mode).
     *   The <option selected> in the template is the first mode.
     *
     *   const picker = WorkLog.createRangePicker({ root, onChange({ start, end }) {} });
     *   picker.get() → { start, end }
     *
     * Without flatpickr, "Custom" is disabled.
     * ------------------------------------------------------------------ */
    function createRangePicker({ root, onChange }) {
        const select = root.querySelector('[data-range="mode"]');
        const input  = root.querySelector('[data-range="input"]');
        const prev   = root.querySelector('[data-range="prev"]');
        const next   = root.querySelector('[data-range="next"]');
        const todayKey = date.todayKey();
        const separator = ` ${__('to', 'worklog')} `;

        // First mode = the <option selected> in the template ("day" on All Work Logs)
        let mode  = select.value || 'month';
        let range = date.periodOf(mode === 'custom' ? 'month' : mode, todayKey);
        let picker = null;

        if (typeof window.flatpickr === 'function') {
            picker = window.flatpickr(input, {
                mode: 'range',
                dateFormat: 'Y-m-d',
                clickOpens: false,
                defaultDate: [range.start, range.end],
                locale: { rangeSeparator: separator, firstDayOfWeek: config.startOfWeek },
                onChange(selected, _str, fp) {
                    // Day: one click picks the day
                    if (mode === 'day' && selected.length === 1) fp.close();
                },
                onClose(selected, _str, fp) {
                    if (mode === 'day') {
                        const day = selected.length ? fp.formatDate(selected[0], 'Y-m-d') : range.start;
                        setRange(day, day);
                        return;
                    }
                    if (mode !== 'custom') return;
                    if (!selected.length) { fp.setDate([range.start, range.end], false); return; }
                    const start = fp.formatDate(selected[0], 'Y-m-d');
                    const end   = fp.formatDate(selected[selected.length - 1], 'Y-m-d');
                    setRange(start, end);
                },
            });
        } else {
            const custom = select.querySelector('option[value="custom"]');
            if (custom) custom.disabled = true;
            if (mode === 'custom') mode = 'month';
        }

        function setRange(start, end, notify = true) {
            const changed = start !== range.start || end !== range.end;
            range = { start, end };
            if (picker) picker.setDate(start === end && mode === 'day' ? [start] : [start, end], false);
            else input.value = start === end ? start : start + separator + end;

            // Can't move into a period that starts after today
            next.disabled = mode === 'custom' || date.periodOf(mode, date.addDays(end, 1)).start > todayKey;

            if (changed && notify) onChange({ ...range });
        }

        function applyMode() {
            const arrows   = mode !== 'custom';                    // Day / Week / Month
            const pickable = mode === 'custom' || mode === 'day';  // the field opens the calendar
            prev.hidden = next.hidden = !arrows;
            input.dataset.locked = pickable ? 'false' : 'true';
            if (picker) picker.set('clickOpens', pickable);
        }

        select.addEventListener('change', () => {
            mode = select.value;
            applyMode();
            if (mode === 'custom') {
                setRange(range.start, range.end, false);
                if (picker) picker.open();
                return;
            }
            const p = date.periodOf(mode, todayKey);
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
            el.setAttribute('aria-live', 'polite');
            document.body.appendChild(el);
        }
        el.textContent = message;
        el.dataset.tone = tone || '';
        el.setAttribute('data-show', '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.removeAttribute('data-show'), 2600);
    }

    /* ------------------------------------------------------------------
     * Boot: init every screen on the page once (shortcode or widget),
     * and again when Elementor's editor re-renders a widget.
     * ------------------------------------------------------------------ */
    function boot(type, init) {
        const run = (scope) => {
            (scope || document).querySelectorAll(`[data-wl="${type}"]:not([data-wl-ready])`).forEach((root) => {
                root.setAttribute('data-wl-ready', '');
                try { init(root); } catch (e) { console.error('[Work Log]', e); } // eslint-disable-line no-console
            });
        };

        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => run());
        else run();

        // Elementor (editor preview + frontend): widget name worklog-my-log / worklog-all-logs
        const hook = () => {
            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                window.elementorFrontend.hooks.addAction(`frontend/element_ready/worklog-${type}.default`, ($scope) => run($scope[0]));
            }
        };
        if (window.elementorFrontend && window.elementorFrontend.hooks) hook();
        else if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', hook);
    }

    window.WorkLog = {
        config, api, date, i18n: { __, _n, sprintf },
        formatHours, hoursBetween, formatTime, timeRange, escapeHtml, initials, avatarInner, groupByDay, sumHours,
        tasksLabel, daysLabel, icon, renderCalendar, createRangePicker, toast, boot,
    };
})();
