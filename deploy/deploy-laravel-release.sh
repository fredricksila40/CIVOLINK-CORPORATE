#!/usr/bin/env bash
# ============================================================================
# CIVOLINK corporate Laravel — release deploy with auto-rollback (DELIVERABLE)
# ============================================================================
# Deploys a prebuilt release tarball (vendor included) into releases/<ts>/,
# links shared/.env + shared/storage, flips current atomically, health-checks,
# and rolls back automatically if the health check fails.
#
# NEVER touches nginx config, Control Center, or the database.
# Usage: deploy-laravel-release.sh <release.tar.gz>
# Log:   /var/log/civolink-deploy.log   (brand log name may vary; see log())
# ============================================================================
set -euo pipefail
umask 022

TARBALL="${1:-}"
LOG=/var/log/civolink-deploy.log
HEALTH_URL=""
KEEP=5

log() { echo "[$(date -u +%Y-%m-%dT%H:%M:%SZ)] $*" | tee -a "$LOG"; }
die() { log "DEPLOY ABORT: $*"; exit 1; }

[ -n "$TARBALL" ] || die "usage: $0 <release.tar.gz>"
[ -f "$TARBALL" ] || die "tarball not found: $TARBALL"

# --- locate app root by structure (never by typed brand name) ---
CORP=""
for d in /var/www/*.co.ke/; do
  owner=$(stat -c %U "$d" 2>/dev/null || true)
  [ "$owner" = "root" ] && continue
  [ -d "${d}releases" ] || [ -d "${d}shared" ] || continue
  CORP="$d"
done
[ -n "$CORP" ] || die "corporate app dir not found under /var/www"
APP_ROOT="${CORP%/}"
RELEASES="$APP_ROOT/releases"
SHARED="$APP_ROOT/shared"
CURRENT="$APP_ROOT/current"
STAMP=$(date -u +%Y%m%d-%H%M%S)
NEW="$RELEASES/$STAMP"

log "DEPLOY START: $(basename "$TARBALL") -> $NEW"

# --- preflight gates ---
bash /usr/local/bin/check-backup-freshness.sh >/dev/null 2>&1 \
  || die "backup not fresh — run civolink-backup.sh before deploy"
FREE_KB=$(df -Pk / | awk 'NR==2 {print $4}')
[ "$FREE_KB" -gt 524288 ] || die "disk free $((FREE_KB/1024)) MB (<512 MB)"
tar -tzf "$TARBALL" >/dev/null 2>&1 || die "tarball unreadable: $TARBALL"
nginx -t >/dev/null 2>&1 || die "live nginx config currently broken — fix first"
[ -e "$SHARED/.env" ] || die "shared/.env missing — provision before deploy"
[ -f "$CURRENT/artisan" ] && PREV=$(readlink -f "$CURRENT") || PREV=""

# --- extract ---
mkdir -p "$NEW"
tar -xzf "$TARBALL" -C "$NEW" --strip-components=1 2>/dev/null \
  || tar -xzf "$TARBALL" -C "$NEW"
[ -f "$NEW/artisan" ] || die "artifact has no artisan at root (bad tarball layout)"
[ -f "$NEW/public/index.php" ] || die "artifact has no public/index.php"

# --- shared links + permissions ---
ln -sfn "$SHARED/.env" "$NEW/.env"
rm -rf "$NEW/storage"
ln -sfn "$SHARED/storage" "$NEW/storage"
mkdir -p "$SHARED/storage/framework/views" "$SHARED/storage/framework/cache" \
         "$SHARED/storage/framework/sessions" "$SHARED/storage/logs" \
         "$NEW/bootstrap/cache"
chown -R civolink-www:www-data "$NEW" 2>/dev/null || chown -R www-data:www-data "$NEW"
chown -R www-data:www-data "$SHARED/storage" "$NEW/bootstrap/cache"
chmod -R ug+rwX "$SHARED/storage" "$NEW/bootstrap/cache"

# --- warm caches (safe, read-only w.r.t. DB) ---
( cd "$NEW" && php artisan config:cache --no-ansi >/dev/null 2>&1 && \
  php artisan route:cache --no-ansi >/dev/null 2>&1 && \
  php artisan view:cache --no-ansi >/dev/null 2>&1 ) \
  && log "artisan caches warmed" || log "WARN: artisan cache warm had warnings (continuing)"

# --- atomic symlink flip ---
ln -sfn "$NEW" "$CURRENT.tmp.$$"
mv -T "$CURRENT.tmp.$$" "$CURRENT"
log "current -> $NEW (previous: ${PREV:-none})"

# --- health check (origin-direct, bypasses Cloudflare DNS) ---
HOST=$(basename "$APP_ROOT")
if curl -sSf --max-time 15 --resolve "${HOST}:443:127.0.0.1" \
     "https://${HOST}/" -o /dev/null; then
  log "HEALTH OK: https://${HOST}/ = 2xx"
else
  log "HEALTH FAILED — auto-rollback"
  if [ -n "$PREV" ]; then
    ln -sfn "$PREV" "$CURRENT.tmp.$$"
    mv -T "$CURRENT.tmp.$$" "$CURRENT"
    log "rolled back to $PREV"
  fi
  die "deploy failed health check"
fi

# --- prune old releases (keep $KEEP newest, never delete current target) ---
CUR_REAL=$(readlink -f "$CURRENT")
ls -1dt "$RELEASES"/*/ 2>/dev/null | tail -n +$((KEEP + 1)) | while read -r old; do
  [ "$(readlink -f "$old")" = "$CUR_REAL" ] && continue
  rm -rf "$old"
  log "pruned release: $old"
done

log "DEPLOY SUCCESS: $NEW"
exit 0
