#!/usr/bin/env bash
# ============================================================================
# CIVOLINK preflight — Laravel cutover gate (DELIVERABLE)
# ============================================================================
# Read-only checks. Run as root on the VPS BEFORE enabling the Laravel
# candidate vhost / flipping the corporate symlink. Exit 0 = all pass.
#
# Usage: preflight-laravel-cutover.sh [--full]
#   --full   also run the isolated restore test (slower, ~10s)
#
# Check groups: backup | services | tls | disk | docroot | nginx | database
# ============================================================================
set -uo pipefail

MODE="${1:-}"
FAIL=0
pass() { printf 'PASS  %s\n' "$1"; }
fail() { printf 'FAIL  %s\n' "$1"; FAIL=1; }
warn() { printf 'WARN  %s\n' "$1"; }

echo "=== CIVOLINK preflight: Laravel cutover ($(date -u +%FT%TZ)) ==="

# --- backup ---
if bash /usr/local/bin/check-backup-freshness.sh >/dev/null 2>&1; then
  pass "backup freshness marker < 26h"
else
  fail "backup missing or stale (run civolink-backup.sh first)"
fi
LATEST=$(ls -1t /var/backups/*/daily/*.tar.gz.gpg 2>/dev/null | head -1 || true)
if [ -n "$LATEST" ]; then
  pass "latest backup archive: $(basename "$LATEST") ($(stat -c%s "$LATEST") bytes)"
else
  fail "no backup archive in daily/"
fi
if [ "$MODE" = "--full" ]; then
  if bash /usr/local/bin/verify-restore.sh >/dev/null 2>&1; then
    pass "isolated restore test (--full)"
  else
    fail "isolated restore test (--full)"
  fi
fi

# --- services ---
for s in nginx php8.5-fpm mysql cron certbot.timer; do
  if [ "$(systemctl is-active "$s" 2>/dev/null)" = "active" ]; then
    pass "service $s active"
  else
    fail "service $s NOT active"
  fi
done
SOCK=$(ls /run/php/php*-fpm.sock 2>/dev/null | head -1 || true)
if [ -n "$SOCK" ]; then
  pass "php-fpm socket: $SOCK"
else
  fail "no php-fpm socket in /run/php/"
fi

# --- tls ---
for cert in /etc/letsencrypt/live/*/fullchain.pem; do
  [ -f "$cert" ] || continue
  end=$(openssl x509 -enddate -noout -in "$cert" | cut -d= -f2)
  days=$(( ( $(date -u -d "$end" +%s) - $(date -u +%s) ) / 86400 ))
  name=$(basename "$(dirname "$cert")")
  if [ "$days" -lt 14 ]; then
    fail "TLS $name expires in $days days (<14)"
  else
    pass "TLS $name expires in $days days"
  fi
done

# --- disk ---
FREE_KB=$(df -Pk / | awk 'NR==2 {print $4}')
if [ "$FREE_KB" -gt 1048576 ]; then
  pass "disk free $((FREE_KB / 1024)) MB (>1 GB)"
else
  fail "disk free $((FREE_KB / 1024)) MB (<1 GB)"
fi

# --- docroot / app layout (brand dir found by glob, never typed) ---
CORP=""
for d in /var/www/*.co.ke/; do
  [ -f "${d}current/index.html" ] || [ -f "${d}current/artisan" ] || continue
  owner=$(stat -c %U "$d")
  [ "$owner" = "root" ] && continue
  CORP="$d"
done
if [ -z "$CORP" ]; then
  fail "corporate app dir not found under /var/www (owner != root)"
else
  pass "corporate dir: $CORP (owner $(stat -c %U "$CORP"))"
  CUR=$(readlink -f "${CORP}current" 2>/dev/null || true)
  if [ -n "$CUR" ] && [ -d "$CUR" ]; then
    pass "current resolves: $CUR"
  else
    fail "current symlink broken in $CORP"
  fi
  # shared layout expected before Laravel cutover
  if [ -e "${CORP}shared/.env" ]; then
    pass "shared/.env exists (existence only, not read)"
  else
    warn "shared/.env absent — create before cutover (copy from release)"
  fi
  if [ -d "${CORP}shared/storage" ]; then
    if [ -w "${CORP}shared/storage" ]; then
      pass "shared/storage writable by root"
    else
      fail "shared/storage not writable"
    fi
  else
    warn "shared/storage absent — create before cutover"
  fi
  if [ -d "${CORP}releases" ]; then
    pass "releases/ dir exists"
  else
    fail "releases/ dir missing"
  fi
fi

# --- nginx ---
if nginx -t >/dev/null 2>&1; then
  pass "live nginx config test (nginx -t)"
else
  fail "live nginx config test FAILED"
fi
ENABLED=$(ls -1 /etc/nginx/sites-enabled/ 2>/dev/null | tr '\n' ' ')
pass "sites-enabled: $ENABLED"
if ls /etc/nginx/sites-available/ >/dev/null 2>&1; then
  pass "sites-available readable"
fi
if [ -f /tmp/nginx-cand/nginx.conf ] && nginx -t -c /tmp/nginx-cand/nginx.conf >/dev/null 2>&1; then
  pass "candidate vhost isolated nginx -t (test tree present)"
else
  warn "candidate test tree absent at /tmp/nginx-cand (rebuild per runbook)"
fi

# --- database (read-only) ---
if mysql -uroot -N -e "SELECT 1;" >/dev/null 2>&1; then
  pass "mysql root socket query (SELECT 1)"
else
  fail "mysql not reachable as root"
fi

# --- monitor posture ---
MONLOG=$(ls /var/log/*monitor*.log 2>/dev/null | head -1 || true)
if [ -n "$MONLOG" ]; then
  LAST=$(tail -1 "$MONLOG")
  case "$LAST" in
    *ALL\ CHECKS\ OK*) pass "monitor last run: ALL CHECKS OK" ;;
    *) warn "monitor last line: $LAST" ;;
  esac
fi

echo "=== preflight result: $([ "$FAIL" -eq 0 ] && echo ALL PASS || echo FAILURES) ==="
exit "$FAIL"
