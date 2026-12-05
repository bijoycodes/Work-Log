# Weekends and holidays (Attend Tech)

Work Log has no work schedule of its own. Weekends and holidays come from the **Attend Tech** plugin — and only when it is there.

## Without Attend Tech

- `window.worklogConfig.attendTech` is `false`, so the screens don't even call `/off-days`.
- `/off-days` answers `{}`.
- No day is shown as weekend / holiday; the legend leaves those two out. A past day without entries is "No log".
- Nothing else changes. No errors, no notices.

## With Attend Tech

`Integrations\AttendTech::off_days( $user_id, $start, $end )` returns `[ 'Y-m-d' => 'weekend'|'holiday' ]`:

1. **Days Attend Tech already built** — `{prefix}attend_tech_daily.status` for the user (`weekend` / `holiday`). Days with any other status are work days and are not looked up again.
2. **Other days** (not built yet, e.g. no device ID) — one by one, at most 400 per request:
   - `HolidayRepository::instance()->for_user_on( $user_id, $date )` → `holiday`
   - `ScheduleRepository::instance()->for_user_on( $user_id, $date )['weekend']` → `weekend` (schedule + duty roster)

So a user on a Friday/Saturday schedule sees Friday/Saturday as weekend; someone on a roster sees their own days off.

## Safety

- "Active" means the class `ForaziTech\AttendTech\Schedules\ScheduleRepository` exists with `instance()` and `for_user_on()` (filter `worklog_attend_tech_active` to force it on / off).
- The daily table is used only if it exists (`SHOW TABLES LIKE`).
- The holiday repository is optional.
- Everything runs inside `try { … } catch ( \Throwable )`. On any error the result is `{}` (logged with `error_log` when `WP_DEBUG` is on).

## Other sources

`worklog_off_days` filters the final list — use it to add days from another plugin:

```php
add_filter( 'worklog_off_days', function ( $days, $user_id, $start, $end ) {
    $days['2026-12-16'] = 'holiday';
    return $days;
}, 10, 4 );
```

When you use this without Attend Tech, also return `true` from `worklog_attend_tech_active` so the screens ask for off-days.
