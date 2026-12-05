# Development

## Setup

```bash
composer dump-autoload -o   # after adding / renaming a class
```

There is no build step: CSS and JS are plain files. `vendor/` is committed so the folder works as soon as it is copied into `wp-content/plugins`.

## Adding a class

1. `includes/<Sub>/<Name>.php` with `namespace ForaziTech\WorkLog\<Sub>;`, the `ABSPATH` guard and (for services) `use ForaziTech\WorkLog\Traits\Singleton;`.
2. Register hooks in the constructor; start it from `Plugin::init_classes()`.
3. `composer dump-autoload -o` (the class map is optimized).

## Conventions

- Prefixes: handles `worklog-`, options / tables / hooks / capability `worklog_`, CSS `wl-` / `--wl-`, JS global `window.WorkLog`.
- Text domain `worklog` in PHP and JS (`wp.i18n`, `wp_set_script_translations`).
- Check capability and nonce (REST cookie auth), sanitize input, escape output, `$wpdb->prepare()` for every query with values.
- PHP 7.4 compatible syntax (no `match`, union types, `?->`, constructor promotion).
- Server rules live in `EntryValidator`; the JS repeats them only for quick feedback.

## Checks before a release

```bash
find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;
node --check assets/js/*.js
```

Optional: [Plugin Check](https://wordpress.org/plugins/plugin-check/) (`wp plugin check worklog`) and PHPCS with the WordPress standard.

Manual test list:

- Logged out → "Please log in" card; subscriber on `[worklog_all_logs]` → "No access".
- Add with hours only; add with start + end (hours "auto"); end before start → error; more than 24 h on a day → error.
- Edit, cancel with Esc, delete.
- Day arrows; "Go to today"; next day disabled on today.
- Calendar Month / Week / Custom (two months side by side); hover popover; click a day opens it in the list.
- All Work Logs: search, pick a person, list / calendar, day detail, CSV.
- With Attend Tech active: weekends grey, holidays blue. Deactivate Attend Tech: no weekends, nothing breaks.
- Elementor: both widgets in the "Work Log" category, work in the editor preview.

## Release

1. Bump the version in `worklog.php` (header + `WORKLOG_PLUGIN_VERSION`), `readme.txt` (`Stable tag`, changelog) and `CHANGELOG.md`. Bump `Installer::DB_VERSION` only when the table changes.
2. Build the zip without dev files (`.distignore`):

```bash
wp dist-archive . ../worklog.zip
```

3. Upload the zip to the site (Plugins → Add New → Upload) or commit to WordPress.org SVN.
