# Work Log

A WordPress plugin for a simple daily work log. Every logged-in user writes what they worked on and how many hours (start / end time optional — the hours are worked out). People with `worklog_view_all` see everyone's history.

- **Shortcodes:** `[worklog_my_log]`, `[worklog_all_logs]`
- **Elementor widgets:** "My Work Log", "All Work Logs" (category *Work Log*)
- **Settings:** wp-admin → Work Log → Settings (full-day hours, editable days, who sees everyone, Attend Tech, data on delete)
- **Weekends / holidays:** from the [Attend Tech](../attend-tech) plugin when it is active; none without it
- **Requires:** WordPress 6.0+, PHP 7.4+

## Install

Copy this folder to `wp-content/plugins/worklog` and activate **Work Log**. `vendor/` (Composer autoloader) is committed, so nothing has to be built on the site.

Activation creates `{prefix}worklog_entries` and gives administrators `worklog_view_all`.

## Use

| Where | What |
|---|---|
| `[worklog_my_log]` | The user's own log: one day's tasks (add / edit / delete), day arrows, calendar (Month / Week / Custom). |
| `[worklog_all_logs]` | People list + one person's history as a list or calendar, stats, CSV export. Needs `worklog_view_all`. |

No attributes and no widget settings: place the shortcode or drag the widget, and the ready-made screen appears. Each screen has a List / Calendar switch at the top and always opens on List.

Not logged in → a "Please log in" card with a login link. No permission → a "No access" card.

## Documentation

| | |
|---|---|
| [docs/architecture.md](docs/architecture.md) | Folders, classes, how a request flows |
| [docs/database-schema.md](docs/database-schema.md) | The entries table |
| [docs/rest-api.md](docs/rest-api.md) | `worklog/v1` endpoints |
| [docs/shortcodes.md](docs/shortcodes.md) | Shortcodes, Elementor widgets, templates |
| [docs/attend-tech.md](docs/attend-tech.md) | Weekends / holidays from Attend Tech |
| [docs/settings.md](docs/settings.md) | wp-admin → Work Log → Settings |
| [docs/hooks.md](docs/hooks.md) | Filters and actions |
| [docs/design.md](docs/design.md) | CSS tokens, classes, calendar states |
| [docs/development.md](docs/development.md) | Local setup, checks, release |

The static mockups the screens were built from are in [design/](design/) (open `design/index.html`).

## License

GPL-2.0-or-later. Bundles [flatpickr](https://flatpickr.js.org/) 4.6.13 (MIT), used only when the theme doesn't already load it.
