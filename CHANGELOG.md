# Changelog

All notable changes to Work Log. Format: [Keep a Changelog](https://keepachangelog.com/), versions: [SemVer](https://semver.org/).

## [1.0.0] — 2026-12-05

### Added
- Custom table `{prefix}worklog_entries` (task, hours, optional start / end time per user and day).
- REST API `worklog/v1`: `entries` (list / add / edit / delete), `people`, `off-days`.
- `[worklog_my_log]`: a day's tasks with add / edit / delete; start + end time work out the hours; calendar view (Month / Week / Custom range, two months per row, hover details).
- `[worklog_all_logs]`: people list with hours, list and calendar history per person, stats, CSV export.
- Elementor widgets "My Work Log" and "All Work Logs" (category "Work Log"). Widgets and shortcodes have no options: they show the ready-made screen with a List / Calendar switch.
- Optional Attend Tech integration for weekends and holidays (nothing shown without it).
- Capability `worklog_view_all` (administrators on activation).
- Settings page (wp-admin → Work Log → Settings), styled like the Attend Tech admin screens (cards, switches, role chips, save sidebar; `assets/css/admin.css`): full-day hours, editable days (older days locked), roles that see everyone, Attend Tech on / off, delete data on uninstall.
- All Work Logs: Day period (default) with a single-date picker; user photos in the people list and profile.
- All Work Logs: administrators can add work for anyone on any past day and edit / delete anyone's tasks (REST `user_id`, filter `worklog_can_edit_all`).
- Uninstall cleanup (`WORKLOG_KEEP_DATA` keeps the data).
