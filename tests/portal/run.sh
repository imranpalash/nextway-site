#!/usr/bin/env bash
# Runs the student portal tests: PHP syntax check, then browser tests against PHP's built-in server.
# Needs: php 8 with pdo_sqlite + fileinfo, node 18+, and the playwright package with Chromium.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PORT="${PORTAL_TEST_PORT:-8765}"
WORK="$(mktemp -d)"
export PORTAL_TEST_PORT="$PORT"

echo "== PHP syntax"
find "$ROOT/portal" "$ROOT/contact.php" -name '*.php' -print0 | xargs -0 -n1 php -l | grep -v '^No syntax errors' || true
if find "$ROOT/portal" -name '*.php' -print0 | xargs -0 -n1 php -l 2>&1 | grep -q 'Parse error'; then exit 1; fi

CONFIG="$(php "$ROOT/tests/portal/setup-env.php" "$WORK")"
NEXTWAY_PORTAL_CONFIG="$CONFIG" php -d upload_max_filesize=12M -d post_max_size=14M -S "127.0.0.1:$PORT" -t "$ROOT" >"$WORK/server.log" 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null || true' EXIT
for i in $(seq 1 50); do curl -fs "http://127.0.0.1:$PORT/portal/login.php" >/dev/null && break; sleep 0.1; done

echo "== Browser tests (work dir: $WORK)"
PORTAL_BASE="http://127.0.0.1:$PORT" PORTAL_WORK="$WORK" node --test --test-concurrency=1 "$ROOT/tests/portal/portal.test.mjs"
STATUS=$?
if grep -E 'PHP (Warning|Notice|Fatal|Deprecated)' "$WORK/server.log"; then echo "PHP warnings found in server log"; exit 1; fi
exit $STATUS
