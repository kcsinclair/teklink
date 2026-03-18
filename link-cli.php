<?php
/**
 * teklink URL Shortener - CLI Management Tool
 *
 * Usage: php link-cli.php <command> [arguments]
 *
 * Commands:
 *   add <shortcode> <url>      Add a new short link
 *   update <shortcode> <url>   Update an existing short link
 *   delete <shortcode>         Delete a short link
 *   get <shortcode>            Show details for a short link
 *   list                       List all short links
 *   default_redirect [url]     Get or set the default redirect URL
 *   summary [logfile]          Show hit counts and last used per link
 *   export [logfile]           Export full log as CSV to STDOUT
 *   help                       Show this help message
 */

/**
* MIT License
* 
* Copyright (c) 2026 Keith Sinclair
* 
* Permission is hereby granted, free of charge, to any person obtaining a copy
* of this software and associated documentation files (the "Software"), to deal
* in the Software without restriction, including without limitation the rights
* to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
* copies of the Software, and to permit persons to whom the Software is
* furnished to do so, subject to the following conditions:
* 
* The above copyright notice and this permission notice shall be included in all
* copies or substantial portions of the Software.
* 
* THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
* IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
* FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
* AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
* LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
* OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
* SOFTWARE.
*/

define('LINKS_FILE', __DIR__ . '/links.json');
define('LOG_FILE', __DIR__ . '/link.log');

// Ensure we're running from the command line
if (php_sapi_name() !== 'cli') {
    exit('This script must be run from the command line.');
}

$argc = $_SERVER['argc'];
$argv = $_SERVER['argv'];

if ($argc < 2) {
    showHelp();
    exit(1);
}

$command = strtolower($argv[1]);

switch ($command) {
    case 'add':
        handleAdd($argc, $argv);
        break;
    case 'update':
        handleUpdate($argc, $argv);
        break;
    case 'delete':
        handleDelete($argc, $argv);
        break;
    case 'get':
        handleGet($argc, $argv);
        break;
    case 'list':
        handleList();
        break;
    case 'default_redirect':
        handleDefaultRedirect($argc, $argv);
        break;
    case 'summary':
        handleSummary($argc, $argv);
        break;
    case 'export':
        handleExport($argc, $argv);
        break;
    case 'help':
        showHelp();
        break;
    default:
        echo "Error: Unknown command '{$command}'.\n\n";
        showHelp();
        exit(1);
}

/**
 * Add a new short link.
 */
function handleAdd(int $argc, array $argv): void
{
    if ($argc < 4) {
        echo "Error: 'add' requires a short code and URL.\n";
        echo "Usage: php link-cli.php add <shortcode> <url>\n";
        exit(1);
    }

    $code = $argv[2];
    $url = $argv[3];

    if (!validateCode($code)) {
        exit(1);
    }
    if (!validateUrl($url)) {
        exit(1);
    }

    $data = loadLinks();
    if ($data === null) {
        exit(1);
    }

    if (isset($data['links'][$code])) {
        echo "Error: Short code '{$code}' already exists.\n";
        echo "Use 'update' to change an existing entry.\n";
        exit(1);
    }

    $data['links'][$code] = [
        'url'     => $url,
        'created' => date('c'),
        'updated' => date('c'),
    ];

    if (!saveLinks($data)) {
        exit(1);
    }

    echo "Added: {$code} -> {$url}\n";
}

/**
 * Update an existing short link.
 */
function handleUpdate(int $argc, array $argv): void
{
    if ($argc < 4) {
        echo "Error: 'update' requires a short code and URL.\n";
        echo "Usage: php link-cli.php update <shortcode> <url>\n";
        exit(1);
    }

    $code = $argv[2];
    $url = $argv[3];

    if (!validateCode($code)) {
        exit(1);
    }
    if (!validateUrl($url)) {
        exit(1);
    }

    $data = loadLinks();
    if ($data === null) {
        exit(1);
    }

    if (!isset($data['links'][$code])) {
        echo "Error: Short code '{$code}' does not exist.\n";
        echo "Use 'add' to create a new entry.\n";
        exit(1);
    }

    $data['links'][$code]['url'] = $url;
    $data['links'][$code]['updated'] = date('c');

    if (!saveLinks($data)) {
        exit(1);
    }

    echo "Updated: {$code} -> {$url}\n";
}

/**
 * Delete a short link.
 */
function handleDelete(int $argc, array $argv): void
{
    if ($argc < 3) {
        echo "Error: 'delete' requires a short code.\n";
        echo "Usage: php link-cli.php delete <shortcode>\n";
        exit(1);
    }

    $code = $argv[2];

    if (!validateCode($code)) {
        exit(1);
    }

    $data = loadLinks();
    if ($data === null) {
        exit(1);
    }

    if (!isset($data['links'][$code])) {
        echo "Error: Short code '{$code}' does not exist.\n";
        exit(1);
    }

    $url = $data['links'][$code]['url'];
    unset($data['links'][$code]);

    if (!saveLinks($data)) {
        exit(1);
    }

    echo "Deleted: {$code} (was -> {$url})\n";
}

/**
 * Show details for a single short link.
 */
function handleGet(int $argc, array $argv): void
{
    if ($argc < 3) {
        echo "Error: 'get' requires a short code.\n";
        echo "Usage: php link-cli.php get <shortcode>\n";
        exit(1);
    }

    $code = $argv[2];

    if (!validateCode($code)) {
        exit(1);
    }

    $data = loadLinks();
    if ($data === null) {
        exit(1);
    }

    if (!isset($data['links'][$code])) {
        echo "Error: Short code '{$code}' does not exist.\n";
        exit(1);
    }

    $entry = $data['links'][$code];
    echo "Short Code: {$code}\n";
    echo "URL:        {$entry['url']}\n";
    echo "Created:    {$entry['created']}\n";
    echo "Updated:    {$entry['updated']}\n";
}

/**
 * List all short links.
 */
function handleList(): void
{
    $data = loadLinks();
    if ($data === null) {
        exit(1);
    }

    if (empty($data['links'])) {
        echo "No links configured.\n";
        return;
    }

    $count = count($data['links']);
    echo "{$count} link(s) configured:\n\n";

    // Calculate column widths
    $codeWidth = 10;
    $urlWidth = 3;
    foreach ($data['links'] as $code => $entry) {
        $codeWidth = max($codeWidth, strlen($code));
        $urlWidth = max($urlWidth, strlen($entry['url']));
    }

    // Print header
    $header = sprintf("  %-{$codeWidth}s  %-{$urlWidth}s  %s", 'SHORT CODE', 'URL', 'CREATED');
    echo $header . "\n";
    echo "  " . str_repeat('-', $codeWidth) . "  " . str_repeat('-', $urlWidth) . "  " . str_repeat('-', 25) . "\n";

    // Print entries
    foreach ($data['links'] as $code => $entry) {
        $created = $entry['created'] ?? '-';
        echo sprintf("  %-{$codeWidth}s  %-{$urlWidth}s  %s\n", $code, $entry['url'], $created);
    }
}

/**
 * Get or set the default redirect URL.
 */
function handleDefaultRedirect(int $argc, array $argv): void
{
    $data = loadLinks();
    if ($data === null) {
        exit(1);
    }

    // No argument: show current default_redirect
    if ($argc < 3) {
        $current = $data['default_redirect'] ?? 'https://domain.com';
        echo "Current default redirect: {$current}\n";
        return;
    }

    // Set new default_redirect
    $url = $argv[2];

    if (!validateUrl($url)) {
        exit(1);
    }

    $data['default_redirect'] = $url;

    if (!saveLinks($data)) {
        exit(1);
    }

    echo "Updated default redirect: {$url}\n";
}

/**
 * Show hit counts and last used date per link.
 */
function handleSummary(int $argc, array $argv): void
{
    $logFile = ($argc >= 3) ? $argv[2] : LOG_FILE;

    $entries = parseLogFile($logFile);
    if ($entries === null) {
        exit(1);
    }

    if (empty($entries)) {
        echo "No log entries found.\n";
        return;
    }

    // Aggregate by code
    $stats = [];
    foreach ($entries as $entry) {
        $code = $entry['code'];
        if (!isset($stats[$code])) {
            $stats[$code] = [
                'hits'      => 0,
                'last_used' => $entry['timestamp'],
            ];
        }
        $stats[$code]['hits']++;
        if ($entry['timestamp'] > $stats[$code]['last_used']) {
            $stats[$code]['last_used'] = $entry['timestamp'];
        }
    }

    // Sort by hits descending
    uasort($stats, function ($a, $b) {
        return $b['hits'] - $a['hits'];
    });

    // Calculate column widths
    $codeWidth = 10;
    $hitsWidth = 4;
    foreach ($stats as $code => $info) {
        $codeWidth = max($codeWidth, strlen($code));
        $hitsWidth = max($hitsWidth, strlen((string)$info['hits']));
    }

    $totalHits = array_sum(array_column($stats, 'hits'));
    $uniqueCodes = count($stats);
    echo "Log: {$logFile}\n";
    echo "{$totalHits} total hit(s) across {$uniqueCodes} link(s)\n\n";

    // Print header
    echo sprintf("  %-{$codeWidth}s  %{$hitsWidth}s  %s\n", 'SHORT CODE', 'HITS', 'LAST USED');
    echo "  " . str_repeat('-', $codeWidth) . "  " . str_repeat('-', $hitsWidth) . "  " . str_repeat('-', 19) . "\n";

    // Print entries
    foreach ($stats as $code => $info) {
        echo sprintf("  %-{$codeWidth}s  %{$hitsWidth}d  %s\n", $code, $info['hits'], $info['last_used']);
    }
}

/**
 * Export full log as CSV to STDOUT.
 */
function handleExport(int $argc, array $argv): void
{
    $logFile = ($argc >= 3) ? $argv[2] : LOG_FILE;

    $entries = parseLogFile($logFile);
    if ($entries === null) {
        exit(1);
    }

    if (empty($entries)) {
        echo "No log entries found.\n";
        return;
    }

    // CSV header
    $out = fopen('php://stdout', 'w');
    writeCsv($out, ['timestamp', 'code', 'status', 'destination', 'ip', 'method', 'protocol', 'referer', 'user_agent']);

    foreach ($entries as $entry) {
        writeCsv($out, [
            $entry['timestamp'],
            $entry['code'],
            $entry['status'],
            $entry['destination'],
            $entry['ip'],
            $entry['method'],
            $entry['protocol'],
            $entry['referer'],
            $entry['user_agent'],
        ]);
    }

    fclose($out);
}

/**
 * Write a CSV row, compatible with PHP 7.4 through 8.5+.
 */
function writeCsv($fp, array $fields): void
{
    if (version_compare(PHP_VERSION, '8.4.0', '>=')) {
        fputcsv($fp, $fields, ',', '"', '');
    } else {
        fputcsv($fp, $fields);
    }
}

/**
 * Parse the log file into an array of entries.
 */
function parseLogFile(string $logFile): ?array
{
    if (!file_exists($logFile)) {
        echo "Error: Log file '{$logFile}' not found.\n";
        return null;
    }

    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        echo "Error: Could not read log file '{$logFile}'.\n";
        return null;
    }

    $entries = [];
    $pattern = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} \w+)\] '
        . 'code=(.+?) status=(\w+) destination=(\S+) ip=(\S+) '
        . 'method=(\w+) protocol=(\S+) referer=(\S+) user_agent=(.+)$/';

    foreach ($lines as $line) {
        if (preg_match($pattern, $line, $m)) {
            $entries[] = [
                'timestamp'   => $m[1],
                'code'        => $m[2],
                'status'      => $m[3],
                'destination' => $m[4],
                'ip'          => $m[5],
                'method'      => $m[6],
                'protocol'    => $m[7],
                'referer'     => $m[8],
                'user_agent'  => $m[9],
            ];
        }
    }

    return $entries;
}

/**
 * Show help message.
 */
function showHelp(): void
{
    echo <<<HELP
teklink URL Shortener - CLI Management Tool

Usage: php link-cli.php <command> [arguments]

Commands:
  add <shortcode> <url>      Add a new short link (fails if code exists)
  update <shortcode> <url>   Update an existing short link
  delete <shortcode>         Delete a short link
  get <shortcode>            Show details for a short link
  list                       List all short links
  default_redirect [url]     Get or set the default redirect URL
  summary [logfile]          Show hit counts and last used per link
  export [logfile]           Export full log as CSV to STDOUT
  help                       Show this help message

Short codes may contain letters, numbers, hyphens, and underscores.

Examples:
  php link-cli.php add meeting-with-keith https://calendar.app.google/ophaYrMF3iYoSAjF6
  php link-cli.php update meeting-with-keith https://calendar.app.google/newlink123
  php link-cli.php get meeting-with-keith
  php link-cli.php list
  php link-cli.php delete meeting-with-keith
  php link-cli.php default_redirect
  php link-cli.php default_redirect https://example.com
  php link-cli.php summary
  php link-cli.php summary /path/to/link.log
  php link-cli.php export > links.csv

HELP;
}

/**
 * Validate a short code format.
 */
function validateCode(string $code): bool
{
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $code)) {
        echo "Error: Invalid short code '{$code}'.\n";
        echo "Short codes may only contain letters, numbers, hyphens, and underscores.\n";
        return false;
    }
    return true;
}

/**
 * Validate a URL format.
 */
function validateUrl(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        echo "Error: Invalid URL '{$url}'.\n";
        echo "Please provide a valid URL (e.g., https://example.com).\n";
        return false;
    }
    return true;
}

/**
 * Load links from the JSON file.
 */
function loadLinks(): ?array
{
    if (!file_exists(LINKS_FILE)) {
        // Create the file with an empty structure
        $data = [
            'default_redirect' => 'https://domain.com',
            'links' => [],
        ];
        if (!saveLinks($data)) {
            return null;
        }
        return $data;
    }

    $json = file_get_contents(LINKS_FILE);
    if ($json === false) {
        echo "Error: Could not read " . LINKS_FILE . "\n";
        return null;
    }

    $data = json_decode($json, true);
    if (!is_array($data) || !isset($data['links'])) {
        echo "Error: Invalid format in " . LINKS_FILE . "\n";
        return null;
    }

    return $data;
}

/**
 * Save links to the JSON file with file locking.
 */
function saveLinks(array $data): bool
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

    $fp = fopen(LINKS_FILE, 'c');
    if ($fp === false) {
        echo "Error: Could not open " . LINKS_FILE . " for writing.\n";
        return false;
    }

    if (!flock($fp, LOCK_EX)) {
        echo "Error: Could not acquire lock on " . LINKS_FILE . "\n";
        fclose($fp);
        return false;
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return true;
}
