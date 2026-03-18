#!/bin/bash
#
# tek42.io URL Shortener - Test Suite
#
# Runs all tests against link-cli.php and link.php, reporting pass/fail.
# Backs up and restores links.json and link.log so existing data is preserved.
#
scp tyr:/opt/tek42.io/tek42-link/link.log link-prod.log
php link-cli.php summary link-prod.log 
