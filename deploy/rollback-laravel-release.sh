#!/usr/bin/env bash
# ============================================================================
# CIVOLINK corporate Laravel — manual release rollback (DELIVERABLE)
# ============================================================================
# Flips current/ to an older release and health-checks. Nginx config is NOT
# touched (rollback of the vhost switch is a separate runbook step).
#
# Usage:
#   rollback-laravel-release.sh            # -> newest release that is not current
#   rollback-laravel-release.sh <release>  # -> releases/<release> (basename)
# ============================================================================
set -euo pipefail

TARGET="${1:-}"
LOG=/var/log/civolink-deploy.log
log() { echo "[$(date -u +%Y-%m-%dT%H:%M:%SZ)] $*" | tee -a "$LOG"; }
die() { log "ROLLBACK ABORT: $*"; exit 1; }

# --- locate app root by structure ---
CORP=""
for d in /var/www/*.co.ke/; do
  owner=$(stat -c %U "$d" 2>/dev/null || true)
  [ "$owner" = "root" ] && continue
  [ -d "${d}releases" ] || continue
  CORP="$d"
done
[ -n "$CORP" ] || die "corporate app dir not found"
APP_ROOT="${CORP%/}"
RELEASES="$APP_ROOT/releases"
CURRENT="$APP_ROOT/current"
CUR_REAL=$(readlink -f "$CURRENT" 2>/dev/null || true)

if [ -n "$TARGET" ]; then
  DEST="$RELEASES/$TARGET"
else
  DEST=""
  for r in $(ls -1dt "$RELEASES"/*/ 2>/dev/null); do
    [ "$(readlink -f "$r")" = "$CUR_REAL" ] && continue
    DEST="${r%/}"
    break
  done
fi
[ -n "$DEST" ] && [ -d "$DEST" ] || die "no rollback target found"
[ -f "$DEST/artisan" ] || die "target has no artisan: $DEST"
[ "$(readlink -f "$DEST")" = "$CUR_REAL" ] && die "target is already current"

log "ROLLBACK START: current=$CUR_REAL -> $DEST"
ln -sfn "$DEST" "$CURRENT.tmp.$$"
mv -T "$CURRENT.tmp.$$" "$CURRENT"
log "current -> $DEST"

HOST=$(basename "$APP_ROOT")
if curl -sSf --max-time 15 --resolve "${HOST}:443:127.0.0.1" \
     "https://${HOST}/" -o /dev/null; then
  log "ROLLBACK SUCCESS: health OK on $DEST"
  exit 0
else
  log "ROLLBACK health check FAILED — investigate immediately"
  exit 1
fi
