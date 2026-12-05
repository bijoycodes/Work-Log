# Settings

**wp-admin → Work Log → Settings** (needs `manage_options`). Also linked as "Settings" on the Plugins screen. The screen uses the same design as the Attend Tech admin screens: cards, switches, role chips and a sidebar with the Save button, a few numbers and the shortcodes (`assets/css/admin.css`, loaded on this screen only).

Everything is stored in one option, `worklog_settings`. Read a value with `ForaziTech\WorkLog\Admin\Settings::get( 'key' )`.

| Setting | Key | Default | What it does |
|---|---|---|---|
| Full day | `daily_target` | 8 | Hours that make a calendar day green (less = yellow). The `worklog_daily_target` filter still wins. |
| Editable days | `days_back` | 0 | How many past days users can add / edit / delete work for. 0 = no limit. Older days stay visible but are locked (form hidden, REST answers `worklog_day_locked`). Administrators are never locked. |
| All Work Logs | `view_roles` | administrator | Roles that get the `worklog_view_all` capability. Saving adds / removes the capability so roles match the boxes. The boxes show who has it now, also when it was given with a role editor. Administrators always have it. |
| Attend Tech | `attend_tech` | on | Show weekends and holidays from Attend Tech. Has no effect when Attend Tech isn't active. The `worklog_attend_tech_active` filter still wins. |
| When the plugin is deleted | `delete_data` | on | Untick to keep the table and settings when the plugin is deleted. `define( 'WORKLOG_KEEP_DATA', true )` in `wp-config.php` also keeps them. |
