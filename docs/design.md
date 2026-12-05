# Design

The screens follow the same design system as Attend Tech and the Forazi Tech child theme (Poppins, dark green `#064403`, borders first, soft status colors). The static mockups are in `design/`.

## Tokens — `assets/css/variables.css`

Every token reads the theme's global variable first, then falls back:

```css
--wl-color-primary: var(--dark-green, #064403);
--wl-color-border:  var(--border, #E4E9DC);
```

Use only `--wl-*` variables in plugin CSS. Groups: brand & base colors, status pairs (`--wl-status-{success|warning|danger|neutral|blue|…}-{bg|text}`), typography sizes, spacing, radius, shadows, transitions.

## CSS — `assets/css/worklog.css`

- Every rule is nested under `.wl-app` (native CSS nesting) so theme resets for `button`, `input`, `table`, `label` don't leak in.
- Modifiers are compound selectors: `&.wl-btn--primary` (never `&--primary`, which doesn't work in native nesting).
- State lives in `data-*` attributes: `.wl-app[data-view]`, `[data-loading]`, `.wl-calendar__day[data-state]`, `tr[data-row-state]`, `[aria-selected]`, `[aria-pressed]`.
- Calendar day colors go through `--wl-day-bg` / `--wl-day-color`, so a theme's `button:hover` background can't replace them.
- Outside `.wl-app`: the toast (appended to `<body>`) and the keyframes.

## Blocks

| Block | |
|---|---|
| `.wl-head` | page heading + tabs |
| `.wl-tabs` | List / Calendar switch (radio inputs) |
| `.wl-card` | white bordered box, `__header`, `__title`, `__subtitle` |
| `.wl-add` | add / edit form (`[data-editing]`) |
| `.wl-table` | tables (`.wl-num`, `.wl-idx`, `.wl-time-range`) |
| `.wl-range` | Month / Week / Custom filter (`.wl-daterange[data-locked]`) |
| `.wl-calendars` › `.wl-calendar` | two month cards per row (one below 900px) |
| `.wl-calendar__day` | a day; `__date`, `__value`, `__details` (hover popover) |
| `.wl-split`, `.wl-people`, `.wl-person`, `.wl-panel` | All Work Logs layout |
| `.wl-stats` › `.wl-stat` (`--featured`) | numbers row |
| `.wl-empty` | empty / notice state |
| `.wl-toast` | message bottom-right |

## Calendar day states (`data-state`)

| State | Meaning | Color |
|---|---|---|
| `full` | hours ≥ daily target (8) | green |
| `low` | 0 < hours < target | yellow |
| `missing` | past work day, nothing logged ("No log") | red |
| `weekend` | weekend (Attend Tech) | grey |
| `holiday` | holiday (Attend Tech) | blue |
| `empty` | today, nothing yet | light green, outlined |
| `future` | after today | faded |
| `out` | in the month but outside the range | faded |
| `pad` | grid filler | invisible |

Narrow month cards (≤ 420px, e.g. inside All Work Logs) hide the "Weekend / Holiday / No log" words; the color and legend carry the meaning.
