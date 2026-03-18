# teklink URL Shortener

## Project Overview
A PHP-based URL shortener that redirects short codes (e.g., `/link/meeting-with-keith`) to full URLs via 302 redirects. Unmatched codes redirect to `https://default.domain`.

## Architecture
- Single-file PHP app — no frameworks, no dependencies
- Configuration stored in `links.json` (not a database)
- Apache `mod_rewrite` routes `/link/<code>` to `link.php`

## Key Files
- `link.php` — Web-facing redirect handler
- `link-cli.php` — CLI tool for managing links (`add`, `update`, `delete`, `get`, `list`, `summary`, `export`, `help`)
- `links.json` — Short code configuration (JSON)
- `.htaccess` — Rewrite rules + blocks browser access to `.json` and `.log` files
- `link-test.sh` — Bash test suite (70 tests)

## Conventions
- PHP 7.4+ compatible (no short closures, no match expressions)
- Short codes validated with regex: `[a-zA-Z0-9_-]+`
- URLs validated with `filter_var(FILTER_VALIDATE_URL)`
- File locking (`flock`) used for all JSON writes
- Log format: `[timestamp] code=X status=X destination=X ip=X method=X protocol=X referer=X user_agent=X`

## Testing
Run `./link-test.sh` — it backs up and restores `links.json` and `link.log` automatically.

## Important Notes
- `links.json` is tracked in git (contains link data); `link.log` is gitignored
- The CLI tool (`link-cli.php`) refuses to run outside of `php_sapi_name() === 'cli'`
- Default redirect target is defined as `DEFAULT_REDIRECT` constant in `link.php`
