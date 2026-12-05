=== Work Log ===
Contributors: forazitech
Tags: work log, timesheet, time tracking, daily report, elementor
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple daily work log: every user writes what they worked on and for how many hours. Admins see everyone's history in a list or calendar.

== Description ==

Work Log lets each logged-in user keep a daily log of their work:

* **Task name and hours** — that's all that is needed.
* **Optional start and end time** — give both and the hours are worked out for you.
* **Any past day** — move back day by day, or click a day in the calendar.
* **Calendar view** — hours per day for a month, a week or a custom date range, two months in a row. Hover a day to see its tasks.

People with the `worklog_view_all` capability (administrators by default) get an **All Work Logs** screen:

* People list with photos and each person's hours in the chosen period, with search.
* Period: a single day (default), month, week or custom range.
* Every day of the period in a list (tasks, times, day total) or a calendar.
* Total hours, days logged and average per day.
* **Export CSV** of the selected person and period.

= Settings =

**Work Log → Settings** in wp-admin: hours for a full day, how many past days stay editable, which roles see everyone's log, Attend Tech weekends on / off, and whether to keep the data when the plugin is deleted.

= Two shortcodes, two Elementor widgets =

* `[worklog_my_log]` — the logged-in user's own work log.
* `[worklog_all_logs]` — everyone's work log (needs `worklog_view_all`).

With Elementor active, the same two screens are in the **Work Log** category of the widget panel ("My Work Log" and "All Work Logs") — drag and drop them onto any page.

Both are ready-made: no attributes and no widget settings. Each screen has its own List / Calendar switch.

= Weekends and holidays (optional) =

Work Log has no schedule of its own. If the **Attend Tech** plugin is active, the calendar shows each user's weekends and holidays exactly as Attend Tech sees them. Without Attend Tech no day is marked as a weekend — every past day without a log simply shows "No log". Nothing breaks either way.

= For developers =

* REST API under `/wp-json/worklog/v1/` (entries, people, off-days).
* Filters: `worklog_can_log`, `worklog_can_view_all`, `worklog_can_change_entry`, `worklog_daily_target`, `worklog_people_query_args`, `worklog_person_meta`, `worklog_off_days`, `worklog_attend_tech_active`, `worklog_template`.
* Actions: `worklog_entry_created`, `worklog_entry_updated`, `worklog_entry_deleted`.
* Templates can be overridden from the theme: `yourtheme/worklog/my-log.php`, `all-logs.php`, `notice.php`.

== Installation ==

1. Upload the `worklog` folder to `/wp-content/plugins/`, or install the zip from **Plugins → Add New → Upload Plugin**.
2. Activate **Work Log**. This creates the `{prefix}worklog_entries` table and gives administrators the `worklog_view_all` capability.
3. Add `[worklog_my_log]` to the page your team uses (or drag the "My Work Log" Elementor widget onto it).
4. Add `[worklog_all_logs]` to a page for managers (or the "All Work Logs" widget).

To let another role see everyone's log, give it the `worklog_view_all` capability with a role editor plugin.

== Frequently Asked Questions ==

= Who can add work? =

Every logged-in user. Users only ever see, edit and delete their own entries. Use the `worklog_can_log` filter to limit it.

= Can users log future days? =

No. Days up to today (in the site's timezone) only. A day can't hold more than 24 hours in total.

= Where do weekends come from? =

From the Attend Tech plugin, when it is active (schedules, duty rosters and holidays). Without it no weekends are shown.

= What is a "full" day in the calendar? =

8 hours or more is green, less is yellow. Change it in Work Log → Settings → Full day.

= What happens to the data when I delete the plugin? =

Deleting the plugin from the Plugins screen removes the table, its settings and the capability. To keep the data, untick "Delete all work log entries and settings" in Work Log → Settings (or add `define( 'WORKLOG_KEEP_DATA', true );` to `wp-config.php`). Deactivating never deletes anything.

== Screenshots ==

1. My Work Log — a day's tasks with the add form.
2. My Work Log — calendar with hover details.
3. All Work Logs — people list and history.

== Changelog ==

= 1.0.0 =
* First release: daily entries (task, hours, optional start / end time), list and calendar views, All Work Logs screen with CSV export and admin add / edit for anyone on any past day, two shortcodes, two Elementor widgets, optional Attend Tech weekends and holidays.

== Upgrade Notice ==

= 1.0.0 =
First release.
