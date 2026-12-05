# Shortcodes, Elementor widgets, templates

## `[worklog_my_log]`

The logged-in user's own work log.

- **List view** — one day: tasks with time and hours, total. Add, edit (pencil), delete (bin). `‹ ›` move one day; "Go to today" jumps back. No future days.
- **Form** — Task name (required), Start / End (optional, flatpickr time picker), Hours. Start + End → Hours is filled in and locked ("auto").
- **Calendar view** — Month / Week / Custom range. Days older than Settings → *Editable days* are locked: visible, but no form and no edit / delete. One card per month, two per row. Green = daily target reached, yellow = less, red = past work day without a log, grey = weekend, blue = holiday (the last two only with Attend Tech). Hover a day for its tasks; click it to open that day in the list.

## `[worklog_all_logs]`

Needs `worklog_view_all` (administrators by default).

- **People list** — everyone with their photo and hours in the period; search by name or role. Opens on yourself. Photos come from `get_avatar_url()` (the theme's uploaded photo, else Gravatar); without one the initials show.
- **Period** — Day (default: today; ‹ › move a day, click the field to pick one) / Month / Week / Custom for the whole screen.
- **List view** — every day of the period up to today, newest first: tasks + day total, "Not logged" for missed work days, weekends / holidays greyed.
- **Calendar view** — like My Work Log; click a day to list its tasks below.
- **Stats** — total hours, days logged, average per logged day.
- **Add / edit (admins)** — users with `manage_options` (filter `worklog_can_edit_all`) see an "Add work for {name}" form with a date field (any past day), edit / delete buttons on every task (list and calendar day detail) and a + button on each day. The Editable days lock does not apply to them.
- **Export CSV** — Date, Start, End, Task, Hours of the selected person and period (UTF-8 with BOM for Excel; cells starting with `= + - @` are prefixed with `'`).

## No options

Neither shortcode takes attributes; they print the ready-made screen. Both screens open on **List** and switch to **Calendar** with the tabs at the top.

Visitors who are not logged in see a "Please log in" card with a login link (back to the same page). Users without permission see a "No access" card.

## Elementor widgets

With Elementor active, the panel has a **Work Log** category with:

| Widget | Name | Same as |
|---|---|---|
| My Work Log | `worklog-my-log` | `[worklog_my_log]` |
| All Work Logs | `worklog-all-logs` | `[worklog_all_logs]` |

The widgets have no settings: drag one onto the page and the screen appears. They render through `Shortcodes::render()`, so output and permissions are the same as the shortcodes. The JS re-initialises when the editor re-renders a widget (`frontend/element_ready/worklog-…default`).

## Templates

`templates/my-log.php`, `templates/all-logs.php`, `templates/notice.php` (+ `templates/parts/range.php`, `legend.php`).

Override in a theme by copying to `yourtheme/worklog/{name}.php`, or point to any file with the `worklog_template` filter. Keep every `data-wl`, `data-ref`, `data-range` and `data-view-switch` attribute — the JS looks for them.

## Assets

Enqueued only on pages that show a screen:

| Handle | File |
|---|---|
| `worklog-variables` | `assets/css/variables.css` |
| `worklog` | `assets/css/worklog.css` (+ flatpickr style) |
| `worklog-common` | `assets/js/common.js` (+ `wp-i18n`, flatpickr) |
| `worklog-my-log` / `worklog-all-logs` | screen scripts |

flatpickr: if the theme registered `flatpickr-script` + `flatpickr-style` (the Forazi Tech child theme does), that copy is used; otherwise the bundled `assets/vendor/flatpickr`.
