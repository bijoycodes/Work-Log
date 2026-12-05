# Architecture

## Folders

```
worklog/
├── worklog.php              bootstrap: constants, activation hook, Plugin::instance() on plugins_loaded
├── uninstall.php            drops the table, option and capability (unless WORKLOG_KEEP_DATA)
├── composer.json            PSR-4: ForaziTech\WorkLog\ → includes/
├── vendor/                  Composer autoloader (committed)
├── includes/
│   ├── Plugin.php           starts every part below
│   ├── Assets.php           registers CSS / JS + window.worklogConfig
│   ├── Capabilities.php     who may log / see everyone
│   ├── Icons.php            inline SVG icons for templates
│   ├── Admin/Settings.php   wp-admin → Work Log → Settings (option worklog_settings)
│   ├── Install/Installer.php        table (dbDelta), DB version, activation
│   ├── Entries/EntryRepository.php  all SQL for entries
│   ├── Entries/EntryValidator.php   rules for an entry (the trusted check)
│   ├── Rest/Routes.php              registers worklog/v1 + shared range args
│   ├── Rest/EntriesController.php   /entries
│   ├── Rest/PeopleController.php    /people
│   ├── Rest/OffDaysController.php   /off-days
│   ├── Integrations/AttendTech.php  weekends / holidays (safe without Attend Tech)
│   ├── Shortcode/Shortcodes.php     [worklog_my_log], [worklog_all_logs], template loader
│   ├── Elementor/Elementor.php      category + widget registration
│   ├── Elementor/Widgets/*.php      BaseWidget, MyLogWidget, AllLogsWidget
│   └── Traits/                      Singleton, Log
├── templates/               my-log.php, all-logs.php, notice.php, parts/ (theme-overridable)
├── assets/
│   ├── css/variables.css    --wl-* design tokens
│   ├── css/worklog.css      all screens, nested under .wl-app
│   ├── js/common.js         window.WorkLog: REST client, dates, calendar, range picker, toast, boot
│   ├── js/my-log.js         [worklog_my_log]
│   ├── js/all-logs.js       [worklog_all_logs]
│   └── vendor/flatpickr/    fallback copy of flatpickr
├── design/                  static HTML mockups (not shipped)
└── docs/                    this documentation (not shipped)
```

## Request flow

1. A page with `[worklog_my_log]` (or the widget) renders → `Shortcodes::render()` checks login + capability, enqueues the assets and includes `templates/my-log.php`. The template has only structure; every element the JS needs has `data-ref="…"`.
2. `common.js` reads `window.worklogConfig` (REST URL, nonce, site "today", week start, time format, daily target, whether Attend Tech is active).
3. `WorkLog.boot('my-log', init)` runs `init(root)` once per `[data-wl="my-log"]` — on page load and again when the Elementor editor re-renders the widget.
4. The screen keeps a `state` object; actions call the REST API, then `render()` rebuilds the screen from `state`.
5. The REST controllers check permissions, `EntryValidator` checks the data, `EntryRepository` runs the SQL.

## Rules worth knowing

- Users add / edit / delete **only their own** entries (`worklog_can_change_entry` filter to change it).
- Reading someone else's entries, `/people` and `[worklog_all_logs]` need `worklog_view_all`.
- No future days (site timezone), and nothing older than Settings → Editable days (when set; admins with `worklog_can_edit_all` skip this lock and may write for any user). A day holds at most 24 h. Start + end → hours = end − start (the server recalculates; the sent hours are ignored).
- The date of an entry never changes on edit.
- Deleting a WordPress user deletes their entries (`deleted_user`).
