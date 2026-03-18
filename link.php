<?php
/**
 * teklink URL Shortener - Redirect Handler
 *
 * Reads short codes from the URL, looks them up in links.json,
 * and redirects to the destination URL via 302.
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

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Load links configuration (includes default_redirect)
$linksData = loadLinks();

if ($linksData === null) {
    http_response_code(500);
    exit('Configuration Error');
}

$defaultRedirect = $linksData['default_redirect'] ?? 'https://default.domain';

// Extract and validate the short code
$code = isset($_GET['code']) ? $_GET['code'] : '';

if ($code === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $code)) {
    logRequest($code, false, $defaultRedirect);
    header('Location: ' . $defaultRedirect, true, 302);
    exit;
}

// Look up the short code
if (isset($linksData['links'][$code])) {
    $destinationUrl = $linksData['links'][$code]['url'];
    logRequest($code, true, $destinationUrl);
    header('Location: ' . $destinationUrl, true, 302);
    exit;
}

// Short code not found — redirect to default
logRequest($code, false, $defaultRedirect);
header('Location: ' . $defaultRedirect, true, 302);
exit;

/**
 * Load and parse the links JSON file.
 */
function loadLinks(): ?array
{
    if (!file_exists(LINKS_FILE) || !is_readable(LINKS_FILE)) {
        return null;
    }

    $json = file_get_contents(LINKS_FILE);
    if ($json === false) {
        return null;
    }

    $data = json_decode($json, true);
    if (!is_array($data) || !isset($data['links'])) {
        return null;
    }

    return $data;
}

/**
 * Log the incoming request to the log file.
 */
function logRequest(string $code, bool $found, string $destination): void
{
    $timestamp = date('Y-m-d H:i:s T');
    $ip = getClientIp();
    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '-';
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '-';
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '-';
    $protocol = isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : '-';
    $status = $found ? 'FOUND' : 'NOT_FOUND';

    $logEntry = sprintf(
        "[%s] code=%s status=%s destination=%s ip=%s method=%s protocol=%s referer=%s user_agent=%s\n",
        $timestamp,
        $code ?: '(empty)',
        $status,
        $destination,
        $ip,
        $method,
        $protocol,
        $referer,
        $userAgent
    );

    file_put_contents(LOG_FILE, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Determine the client IP address, checking for proxy headers.
 */
function getClientIp(): string
{
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // Take the first IP if there are multiple (comma-separated)
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }

    if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        return $_SERVER['HTTP_X_REAL_IP'];
    }

    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}
