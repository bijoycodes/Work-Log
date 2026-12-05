# Filters and actions

## Permissions

| Filter | Args | Default |
|---|---|---|
| `worklog_can_log` | `bool $can, int $user_id` | logged in with `read` |
| `worklog_can_view_all` | `bool $can, int $user_id` | has `worklog_view_all` |
| `worklog_can_change_entry` | `bool $can, array $entry, int $user_id` | own entry only |
| `worklog_can_edit_all` | `bool $can, int $user_id` | has `manage_options` — add / edit / delete anyone's work on any past day, ignoring Editable days |

```php
// Only employees and shop managers may log work.
add_filter( 'worklog_can_log', function ( $can, $user_id ) {
    $user = get_userdata( $user_id );
    return $can && array_intersect( [ 'employee', 'shop_manager' ], (array) $user->roles );
}, 10, 2 );
```

## Screens

| Filter | Args | |
|---|---|---|
| `worklog_daily_target` | `float $hours` (Settings → Full day) | hours that make a day green in the calendar |
| `worklog_people_query_args` | `array $args` | `get_users()` args for the people list |
| `worklog_person_meta` | `string $label, WP_User $user` | line under a name (role by default) |
| `worklog_template` | `string $file, string $name` | template file for `my-log`, `all-logs`, `notice` |

```php
// Only people with the "employee" role in the All Work Logs list.
add_filter( 'worklog_people_query_args', function ( $args ) {
    $args['role__in'] = [ 'employee' ];
    return $args;
} );
```

## Weekends / holidays

| Filter | Args | |
|---|---|---|
| `worklog_attend_tech_active` | `bool $active` | force the Attend Tech integration on / off |
| `worklog_off_days` | `array $days, int $user_id, string $start, string $end` | final `[ 'Y-m-d' => 'weekend'|'holiday' ]` |

## Actions

| Action | Args |
|---|---|
| `worklog_entry_created` | `array $entry` |
| `worklog_entry_updated` | `array $entry` |
| `worklog_entry_deleted` | `array $entry` |

`$entry` = `{ id, user_id, date, task, hours, start, end }`.
