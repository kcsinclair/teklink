#!/bin/bash
#
# teklink URL Shortener - Test Suite
#
# Runs all tests against link-cli.php and link.php, reporting pass/fail.
# Backs up and restores links.json and link.log so existing data is preserved.
#
# MIT License
# 
# Copyright (c) 2026 Keith Sinclair
# 
# Permission is hereby granted, free of charge, to any person obtaining a copy
# of this software and associated documentation files (the "Software"), to deal
# in the Software without restriction, including without limitation the rights
# to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
# copies of the Software, and to permit persons to whom the Software is
# furnished to do so, subject to the following conditions:
# 
# The above copyright notice and this permission notice shall be included in all
# copies or substantial portions of the Software.
# 
# THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
# IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
# FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
# AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
# LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
# OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
# SOFTWARE.
# 

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
CLI_SCRIPT="${SCRIPT_DIR}/link-cli.php"
LINKS_FILE="${SCRIPT_DIR}/links.json"
LOG_FILE="${SCRIPT_DIR}/link.log"
LINK_PHP="${SCRIPT_DIR}/link.php"

PASS=0
FAIL=0

# Wrapper to call the CLI with proper quoting
run_cli() {
    php "$CLI_SCRIPT" "$@"
}

# Wrapper to run link.php with simulated server vars.
# PHP CLI cannot capture header() output, so we verify redirects via the log file.
run_link_php() {
    local code="$1"
    local ip="${2:-127.0.0.1}"
    local agent="${3:-TestAgent/1.0}"
    local referer="${4:-}"
    local xff="${5:-}"

    php -r "
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REMOTE_ADDR'] = '$ip';
\$_SERVER['HTTP_USER_AGENT'] = '$agent';
\$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
\$_GET['code'] = '$code';
if ('$referer' !== '') \$_SERVER['HTTP_REFERER'] = '$referer';
if ('$xff' !== '') \$_SERVER['HTTP_X_FORWARDED_FOR'] = '$xff';
ob_start();
include '$LINK_PHP';
ob_end_clean();
" 2>&1
}

pass() {
    PASS=$((PASS + 1))
    echo "  PASS: $1"
}

fail() {
    FAIL=$((FAIL + 1))
    echo "  FAIL: $1"
}

# Run a test: check if output contains expected string
assert_contains() {
    local description="$1"
    local output="$2"
    local expected="$3"

    if echo "$output" | grep -qF "$expected"; then
        pass "$description"
    else
        fail "$description (expected: '$expected')"
    fi
}

# Run a test: check exit code
assert_exit_code() {
    local description="$1"
    local actual="$2"
    local expected="$3"

    if [ "$actual" -eq "$expected" ]; then
        pass "$description"
    else
        fail "$description (expected exit $expected, got $actual)"
    fi
}

# --- Setup: back up existing files ---

echo "Setting up test environment..."

if [ -f "$LINKS_FILE" ]; then
    cp "$LINKS_FILE" "${LINKS_FILE}.bak"
fi
if [ -f "$LOG_FILE" ]; then
    cp "$LOG_FILE" "${LOG_FILE}.bak"
fi

# Start with a clean state
echo '{ "links": {} }' > "$LINKS_FILE"
rm -f "$LOG_FILE"

echo ""
echo "=== CLI: help ==="

OUTPUT=$(run_cli help 2>&1)
assert_exit_code "help exits 0" $? 0
assert_contains "help shows usage" "$OUTPUT" "Usage: php link-cli.php"
assert_contains "help shows commands" "$OUTPUT" "add <shortcode> <url>"

echo ""
echo "=== CLI: add ==="

OUTPUT=$(run_cli add test-link https://example.com 2>&1)
assert_exit_code "add new link exits 0" $? 0
assert_contains "add confirms creation" "$OUTPUT" "Added: test-link -> https://example.com"

OUTPUT=$(run_cli add another-link https://example.org 2>&1)
assert_exit_code "add second link exits 0" $? 0
assert_contains "add confirms second link" "$OUTPUT" "Added: another-link -> https://example.org"

echo ""
echo "=== CLI: add duplicate ==="

OUTPUT=$(run_cli add test-link https://duplicate.com 2>&1)
assert_exit_code "add duplicate exits 1" $? 1
assert_contains "add duplicate shows error" "$OUTPUT" "already exists"

echo ""
echo "=== CLI: add validation ==="

OUTPUT=$(run_cli add "invalid code!" https://example.com 2>&1)
assert_exit_code "add invalid code exits 1" $? 1
assert_contains "add invalid code shows error" "$OUTPUT" "Invalid short code"

OUTPUT=$(run_cli add valid-code "not-a-url" 2>&1)
assert_exit_code "add invalid url exits 1" $? 1
assert_contains "add invalid url shows error" "$OUTPUT" "Invalid URL"

OUTPUT=$(run_cli add 2>&1)
assert_exit_code "add missing args exits 1" $? 1
assert_contains "add missing args shows usage" "$OUTPUT" "requires a short code and URL"

echo ""
echo "=== CLI: get ==="

OUTPUT=$(run_cli get test-link 2>&1)
assert_exit_code "get existing link exits 0" $? 0
assert_contains "get shows short code" "$OUTPUT" "Short Code: test-link"
assert_contains "get shows url" "$OUTPUT" "URL:        https://example.com"
assert_contains "get shows created" "$OUTPUT" "Created:"
assert_contains "get shows updated" "$OUTPUT" "Updated:"

OUTPUT=$(run_cli get nonexistent 2>&1)
assert_exit_code "get nonexistent exits 1" $? 1
assert_contains "get nonexistent shows error" "$OUTPUT" "does not exist"

echo ""
echo "=== CLI: list ==="

OUTPUT=$(run_cli list 2>&1)
assert_exit_code "list exits 0" $? 0
assert_contains "list shows count" "$OUTPUT" "2 link(s) configured"
assert_contains "list shows test-link" "$OUTPUT" "test-link"
assert_contains "list shows another-link" "$OUTPUT" "another-link"
assert_contains "list shows header" "$OUTPUT" "SHORT CODE"

echo ""
echo "=== CLI: update ==="

OUTPUT=$(run_cli update test-link https://updated.example.com 2>&1)
assert_exit_code "update existing exits 0" $? 0
assert_contains "update confirms change" "$OUTPUT" "Updated: test-link -> https://updated.example.com"

OUTPUT=$(run_cli get test-link 2>&1)
assert_contains "update changed url" "$OUTPUT" "URL:        https://updated.example.com"

OUTPUT=$(run_cli update nonexistent https://example.com 2>&1)
assert_exit_code "update nonexistent exits 1" $? 1
assert_contains "update nonexistent shows error" "$OUTPUT" "does not exist"

OUTPUT=$(run_cli update test-link "bad-url" 2>&1)
assert_exit_code "update invalid url exits 1" $? 1
assert_contains "update invalid url shows error" "$OUTPUT" "Invalid URL"

echo ""
echo "=== CLI: delete ==="

OUTPUT=$(run_cli delete another-link 2>&1)
assert_exit_code "delete existing exits 0" $? 0
assert_contains "delete confirms removal" "$OUTPUT" "Deleted: another-link"

OUTPUT=$(run_cli list 2>&1)
assert_contains "delete removed from list" "$OUTPUT" "1 link(s) configured"

OUTPUT=$(run_cli delete nonexistent 2>&1)
assert_exit_code "delete nonexistent exits 1" $? 1
assert_contains "delete nonexistent shows error" "$OUTPUT" "does not exist"

echo ""
echo "=== CLI: unknown command ==="

OUTPUT=$(run_cli foobar 2>&1)
assert_exit_code "unknown command exits 1" $? 1
assert_contains "unknown command shows error" "$OUTPUT" "Unknown command"

echo ""
echo "=== CLI: empty list ==="

# Clear all links and test empty list
echo '{ "links": {} }' > "$LINKS_FILE"

OUTPUT=$(run_cli list 2>&1)
assert_exit_code "empty list exits 0" $? 0
assert_contains "empty list message" "$OUTPUT" "No links configured"

echo ""
echo "=== link.php: redirect found ==="

# Add a link for PHP tests
run_cli add php-test https://example.com/found > /dev/null 2>&1
rm -f "$LOG_FILE"

run_link_php "php-test" "192.168.1.100" "TestAgent/1.0" "https://referrer.example.com" > /dev/null 2>&1

if [ -f "$LOG_FILE" ]; then
    LOG_CONTENT=$(cat "$LOG_FILE")
    assert_contains "redirect found sends correct destination" "$LOG_CONTENT" "destination=https://example.com/found"
    assert_contains "log records short code" "$LOG_CONTENT" "code=php-test"
    assert_contains "log records found status" "$LOG_CONTENT" "status=FOUND"
    assert_contains "log records ip" "$LOG_CONTENT" "ip=192.168.1.100"
    assert_contains "log records user agent" "$LOG_CONTENT" "user_agent=TestAgent/1.0"
    assert_contains "log records referer" "$LOG_CONTENT" "referer=https://referrer.example.com"
    assert_contains "log records method" "$LOG_CONTENT" "method=GET"
    assert_contains "log records protocol" "$LOG_CONTENT" "protocol=HTTP/1.1"
else
    fail "log file was not created for found redirect"
fi

echo ""
echo "=== link.php: redirect not found ==="

rm -f "$LOG_FILE"

run_link_php "nonexistent" "10.0.0.1" "TestAgent/2.0" > /dev/null 2>&1

if [ -f "$LOG_FILE" ]; then
    LOG_CONTENT=$(cat "$LOG_FILE")
    assert_contains "not found redirects to default" "$LOG_CONTENT" "destination=https://default.domain"
    assert_contains "log records not found status" "$LOG_CONTENT" "status=NOT_FOUND"
    assert_contains "log records not found code" "$LOG_CONTENT" "code=nonexistent"
else
    fail "log file was not created for not-found redirect"
fi

echo ""
echo "=== link.php: empty/invalid code ==="

rm -f "$LOG_FILE"

run_link_php "" "10.0.0.1" "TestAgent/3.0" > /dev/null 2>&1

if [ -f "$LOG_FILE" ]; then
    LOG_CONTENT=$(cat "$LOG_FILE")
    assert_contains "empty code redirects to default" "$LOG_CONTENT" "destination=https://default.domain"
else
    fail "log file was not created for empty code redirect"
fi

echo ""
echo "=== link.php: X-Forwarded-For ==="

rm -f "$LOG_FILE"

OUTPUT=$(run_link_php "php-test" "127.0.0.1" "TestAgent/4.0" "" "203.0.113.50, 70.41.3.18" 2>&1)

if [ -f "$LOG_FILE" ]; then
    LOG_CONTENT=$(cat "$LOG_FILE")
    assert_contains "X-Forwarded-For uses first IP" "$LOG_CONTENT" "ip=203.0.113.50"
else
    fail "log file was not created for X-Forwarded-For test"
fi

# --- Teardown: restore original files ---

# =============================================
# SUMMARY AND EXPORT TESTS
# =============================================

echo ""
echo "--- Summary Command Tests ---"

# Create a test log file with known entries
TEST_LOG="${SCRIPT_DIR}/test-summary.log"
cat > "$TEST_LOG" << 'LOGEOF'
[2026-01-01 10:00:00 UTC] code=alpha status=FOUND destination=https://example.com/a ip=127.0.0.1 method=GET protocol=HTTP/1.1 referer=- user_agent=TestAgent/1.0
[2026-01-01 11:00:00 UTC] code=alpha status=FOUND destination=https://example.com/a ip=127.0.0.1 method=GET protocol=HTTP/1.1 referer=- user_agent=TestAgent/1.0
[2026-01-01 12:00:00 UTC] code=alpha status=FOUND destination=https://example.com/a ip=127.0.0.2 method=GET protocol=HTTP/1.1 referer=https://google.com user_agent=TestAgent/2.0
[2026-01-02 09:00:00 UTC] code=bravo status=FOUND destination=https://example.com/b ip=10.0.0.1 method=GET protocol=HTTP/1.1 referer=- user_agent=TestAgent/1.0
[2026-01-03 08:00:00 UTC] code=(empty) status=NOT_FOUND destination=https://default.domain ip=192.168.1.1 method=GET protocol=HTTP/1.1 referer=- user_agent=Bot/1.0
LOGEOF

# Test 57: summary shows total hits
OUTPUT=$(run_cli summary "$TEST_LOG" 2>&1)
assert_contains "summary shows total hits" "$OUTPUT" "5 total hit(s) across 3 link(s)"

# Test 58: summary shows alpha with 3 hits
assert_contains "summary shows alpha with 3 hits" "$OUTPUT" "alpha"

# Test 59: summary shows bravo with 1 hit
assert_contains "summary shows bravo with 1 hit" "$OUTPUT" "bravo"

# Test 60: summary shows (empty) for not-found
assert_contains "summary shows (empty) for not-found" "$OUTPUT" "(empty)"

# Test 61: summary shows last used date for alpha
assert_contains "summary shows last used date for alpha" "$OUTPUT" "2026-01-01 12:00:00 UTC"

# Test 62: summary with missing log file fails
OUTPUT=$(run_cli summary nonexistent-file.log 2>&1)
EXIT_CODE=$?
assert_exit_code "summary with missing log file exits 1" "$EXIT_CODE" 1
assert_contains "summary with missing log file shows error" "$OUTPUT" "not found"

echo ""
echo "--- Export Command Tests ---"

# Test 64: export outputs CSV header
OUTPUT=$(run_cli export "$TEST_LOG" 2>&1)
assert_contains "export CSV has header row" "$OUTPUT" "timestamp,code,status,destination,ip,method,protocol,referer,user_agent"

# Test 65: export contains alpha entry
assert_contains "export CSV contains alpha entry" "$OUTPUT" "alpha,FOUND,https://example.com/a"

# Test 66: export contains bravo entry
assert_contains "export CSV contains bravo entry" "$OUTPUT" "bravo,FOUND,https://example.com/b"

# Test 67: export contains not-found entry
assert_contains "export CSV contains not-found entry" "$OUTPUT" "(empty),NOT_FOUND,https://default.domain"

# Test 68: export has correct number of data lines (5 entries + 1 header = 6 lines)
LINE_COUNT=$(echo "$OUTPUT" | wc -l | tr -d ' ')
if [ "$LINE_COUNT" -eq 6 ]; then
    pass "export CSV has correct line count (6)"
else
    fail "export CSV has correct line count (expected 6, got $LINE_COUNT)"
fi

# Test 69: export with missing log file fails
OUTPUT=$(run_cli export nonexistent-file.log 2>&1)
EXIT_CODE=$?
assert_exit_code "export with missing log file exits 1" "$EXIT_CODE" 1

# Test 70: summary with default log (no arg) uses link.log
# Create a minimal link.log for this test
echo '[2026-01-01 00:00:00 UTC] code=default-test status=FOUND destination=https://example.com ip=127.0.0.1 method=GET protocol=HTTP/1.1 referer=- user_agent=Test/1.0' > "$LOG_FILE"
OUTPUT=$(run_cli summary 2>&1)
assert_contains "summary defaults to link.log" "$OUTPUT" "default-test"

# Clean up test log
rm -f "$TEST_LOG"

echo ""
echo "Cleaning up test environment..."

if [ -f "${LINKS_FILE}.bak" ]; then
    mv "${LINKS_FILE}.bak" "$LINKS_FILE"
else
    echo '{ "links": {} }' > "$LINKS_FILE"
fi

if [ -f "${LOG_FILE}.bak" ]; then
    mv "${LOG_FILE}.bak" "$LOG_FILE"
else
    rm -f "$LOG_FILE"
fi

# --- Results ---

echo ""
TOTAL=$((PASS + FAIL))
echo "==============================="
echo "  Results: ${PASS}/${TOTAL} passed"
if [ "$FAIL" -gt 0 ]; then
    echo "  ${FAIL} test(s) FAILED"
    echo "==============================="
    exit 1
else
    echo "  All tests passed!"
    echo "==============================="
    exit 0
fi
