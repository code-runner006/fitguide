#!/usr/bin/env bash
# Smoke test: checks the site is up and that private pages, folders and files are protected.
# Usage:  bash tests/smoke.sh   (optional: pass another base address as the first argument)

BASE="${1:-http://dev.local/fitguide}"
pass=0
fail=0

check() {   # name, expected status, actual status
  if [ "$2" = "$3" ]; then
    echo "PASS  $1"
    pass=$((pass + 1))
  else
    echo "FAIL  $1 (expected $2, got $3)"
    fail=$((fail + 1))
  fi
}

code() { curl -s -o /dev/null -w "%{http_code}" "$@"; }

check "landing page opens"        200 "$(code "$BASE/")"
check "login page opens"          200 "$(code "$BASE/login.php")"
check "signup page opens"         200 "$(code "$BASE/signup.php")"

for p in home foods diary exercises progress profile; do
  check "$p.php redirects when logged out" 302 "$(code "$BASE/$p.php")"
done

check "foods API refuses guests"  401 "$(code "$BASE/api/foods.php")"
check "includes folder blocked"   403 "$(code "$BASE/includes/functions.php")"
check "sql folder blocked"        403 "$(code "$BASE/sql/schema.sql")"
check "db.php blocked"            403 "$(code "$BASE/db.php")"
check "missing page gives 404"    404 "$(code "$BASE/nope.php")"
check ".git folder hidden"        404 "$(code "$BASE/.git/config")"

echo
echo "$pass passed, $fail failed"
[ "$fail" -eq 0 ]