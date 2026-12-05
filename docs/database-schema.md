# Database

One table, created on activation with `dbDelta()` (`Install\Installer`). The schema version is stored in the option `worklog_db_version`; `Installer::maybe_upgrade()` re-runs `dbDelta()` on `init` when `Installer::DB_VERSION` changes. If the table goes missing (e.g. dropped by hand), `Installer::ensure_table()` creates it again on the next admin page load, or when saving an entry fails.

## `{prefix}worklog_entries`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED, AUTO_INCREMENT | primary key |
| `user_id` | BIGINT UNSIGNED | WordPress user |
| `work_date` | DATE | the day the work was done (site timezone) |
| `task` | VARCHAR(255) | task name |
| `hours` | DECIMAL(5,2) UNSIGNED | 0 < hours ≤ 24 |
| `start_time` | TIME NULL | optional |
| `end_time` | TIME NULL | optional; with `start_time`, `hours` = end − start |
| `created_at` | DATETIME | site time (`current_time( 'mysql' )`) |
| `updated_at` | DATETIME | site time |

Indexes: `PRIMARY (id)`, `user_date (user_id, work_date)`, `work_date (work_date)`.

## In code

Always go through `Entries\EntryRepository`:

| Method | |
|---|---|
| `for_range( $user_id, $start, $end )` | entries of a user, by date and start time |
| `totals_by_user( $start, $end )` | `[ user_id => hours ]` |
| `day_total( $user_id, $date, $exclude_id )` | hours already on a day |
| `get( $id )` / `create( $data )` / `update( $id, $data )` / `delete( $id )` | single entry |
| `delete_for_user( $user_id )` | all entries of a user |

Entries come back as `{ id, user_id, date, task, hours, start, end }` — times as `HH:MM`, `''` when empty.

## Removal

`uninstall.php` drops the table, deletes `worklog_db_version` and `worklog_settings`, and removes `worklog_view_all` from every role. Unticking Settings → *Delete all work log entries and settings*, or `define( 'WORKLOG_KEEP_DATA', true );` in `wp-config.php`, skips all of it.
