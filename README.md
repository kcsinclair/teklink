# teklink URL Shortener

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-DA7857?logo=anthropic)](https://claude.ai/code)

A lightweight PHP URL shortener and redirector. Turns long URLs into short, shareable links like `https://default.domain/l/meeting-with-keith`.  Created to handle the new Google Shareable booking page, to take the unwieldy long url and make it nice and short for an email.  

Written to support my business [Tek42](https://tek42.io).

## How It Works

A visitor hits a short URL:

```
https://default.domain/l/meeting-with-keith
```

Apache rewrites this to `link.php`, which looks up `meeting-with-keith` in `links.json` and sends a 302 redirect to the full destination URL. If the short code isn't found, the visitor is redirected to `https://default.domain` (whatever is configured as the default domain). Every request is logged to `link.log`.

## Files

| File | Purpose |
|---|---|
| `link.php` | Redirect handler — validates the short code, looks it up, logs the request, and redirects |
| `link-cli.php` | CLI tool for managing short links (add, update, delete, list, get) |
| `links-example.json` | Example JSON configuration file storing all short code mappings |
| `.htaccess` | Apache rewrite rules and access protection for sensitive files |
| `link.log` | Auto-generated log of all redirect requests |
| `link-test.sh` | Test suite (56 tests) |

## Requirements

- Apache with `mod_rewrite` enabled
- PHP 7.4+
- `AllowOverride All` (or at least `FileInfo`) for the directory

## Setup

1. Copy all files to a directory on your web server, 
   e.g. /opt/default.domain/htdocs/link, or use Apache config to Alias 
   alternate locations
2. Move or copy links-example.json to links.json
3. Ensure `links.json` and the directory are writable by the web server for logging:
   ```bash
   chmod 664 links.json
   touch link.log && chmod 664 link.log
   ```
4. Set the default domain:
   ```php link-cli.php default_redirect https://yourdomain.com
   ```
5. Add your first link:
   ```bash
   php link-cli.php add google https://google.com
   ```
6. Visit `https://yourdefault.domain/link/google` to test.

## CLI Usage

```
php link-cli.php <command> [arguments]
```

### Commands

| Command | Description |
|---|---|
| `add <shortcode> <url>` | Add a new short link (fails if the code already exists) |
| `update <shortcode> <url>` | Update the destination URL of an existing short link |
| `delete <shortcode>` | Remove a short link |
| `get <shortcode>` | Show details for a specific short link |
| `list` | Display all configured short links |
| `help` | Show usage information |

### Examples

```bash
# Add a link
php link-cli.php add meeting-with-keith https://calendar.app.google/ophaYriuy43iYoSAjF6

# Update a link
php link-cli.php update meeting-with-keith https://calendar.app.google/newlink123

# View a link
php link-cli.php get meeting-with-keith

# List all links
php link-cli.php list

# Delete a link
php link-cli.php delete meeting-with-keith
```

Short codes may contain letters, numbers, hyphens, and underscores.

## Logging

Every redirect request is logged to `link.log` with the following details:

```
[2026-02-12 00:55:32 UTC] code=meeting-with-keith status=FOUND destination=https://calendar.app.google/ophaYrMF3iYoSAjF6 ip=192.168.1.100 method=GET protocol=HTTP/1.1 referer=- user_agent=Mozilla/5.0 ...
```

Fields: timestamp, short code, match status (`FOUND`/`NOT_FOUND`), redirect destination, client IP, HTTP method, protocol version, referer, and user agent.

Client IP detection respects `X-Forwarded-For` and `X-Real-IP` headers for proxied requests.

## Security

- Short codes are validated against a strict pattern (`[a-zA-Z0-9_-]+`)
- Only GET requests are accepted; all others return 405
- `links.json` and `link.log` are blocked from direct browser access via `.htaccess`
- The CLI tool refuses to run outside of the command line
- No user input is passed to shell commands or eval

## Running Tests

```bash
./link-test.sh
```

The test suite backs up and restores `links.json` and `link.log`, so existing data is preserved.
