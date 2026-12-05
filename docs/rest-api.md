# REST API — `worklog/v1`

Base: `/wp-json/worklog/v1/`. Cookie authentication: send the `X-WP-Nonce` header (`wp_create_nonce( 'wp_rest' )`; the screens get it from `window.worklogConfig.nonce`). Every route needs a logged-in user.

Ranges: `after` and `before` are required `Y-m-d` days, both included, at most 400 days apart.

## Entries

### `GET /entries?after=&before=&user_id=`

Entries of `user_id` (default: you) in the range, by date and start time. Another user's entries need `worklog_view_all`.

```json
[
  { "id": 17, "user_id": 3, "date": "2026-12-02", "task": "Code review", "hours": 2, "start": "09:00", "end": "11:00" },
  { "id": 18, "user_id": 3, "date": "2026-12-02", "task": "Client call", "hours": 3, "start": "", "end": "" }
]
```

### `POST /entries`

Add an entry for yourself, or with `user_id` for someone else (admins only, see below). Returns the entry with status `201`.

| Field | |
|---|---|
| `date` | required, `Y-m-d`, not in the future (site timezone) |
| `task` | required, max 255 characters |
| `hours` | required unless `start` and `end` are both given; 0 < hours ≤ 24 |
| `start`, `end` | optional `HH:MM`. Both given → `hours` = end − start, end must be after start |
| `user_id` | optional, default you. Another user needs `Capabilities::can_edit_all()` |

The day's total (all of that user's entries on `date`) can't go over 24 hours.

**Admins** (`manage_options`, filter `worklog_can_edit_all`) may add for anyone, and edit / delete anyone's entry, on any past day: the Settings → Editable days lock does not apply to them. Future days are still refused.

### `PATCH /entries/{id}` (also `POST`, `PUT`)

Edit your own entry (admins: any entry): `task`, `hours`, `start`, `end`. The date can't change. Same rules as `POST`.

### `DELETE /entries/{id}`

Delete your own entry (admins: any entry) → `{ "deleted": true, "id": 17 }`.

The screens send PATCH / DELETE as `POST …?_method=PATCH|DELETE`, because some servers block those methods.

## `GET /people?after=&before=`

Needs `worklog_view_all`. Every user (filter `worklog_people_query_args`, default: all users by name, max 500) with their hours in the range.

```json
[ { "id": 3, "name": "Rakib Hasan", "meta": "Editor", "avatar": "https://…", "hours": 162.5 } ]
```

`avatar` is `get_avatar_url()` at 96px with Gravatar default `404` (no photo → the image fails and the screen shows initials).

`meta` is the role name (filter `worklog_person_meta`).

## `GET /off-days?after=&before=&user_id=`

Weekends and holidays of `user_id` (default: you) from Attend Tech. Without Attend Tech: `{}`.

```json
{ "2026-12-04": "weekend", "2026-12-05": "weekend", "2026-12-16": "holiday" }
```

See [attend-tech.md](attend-tech.md).

## Errors

Standard WordPress REST errors: `{ "code": "…", "message": "…", "data": { "status": 400 } }`. The message is translated and shown to the user as is.

| Code | Status |
|---|---|
| `worklog_task_required`, `worklog_task_too_long`, `worklog_invalid_date`, `worklog_future_date`, `worklog_invalid_time`, `worklog_end_before_start`, `worklog_invalid_hours`, `worklog_day_full` | 400 |
| `worklog_invalid_range`, `worklog_range_too_long`, `worklog_invalid_user` | 400 |
| `worklog_day_locked` | 400 (add) / 403 (edit, delete) — older than Settings → Editable days |
| `rest_forbidden` | 401 / 403 |
| `worklog_not_found` | 404 |
| `worklog_db_error` | 500 |
