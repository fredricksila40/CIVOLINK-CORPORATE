# CIVOLINK Production Backup and Recovery

**Date**: 2026-12-15 · **Host**: `162.35.37.121` · **Status: OPERATIONAL (restored 2026-12-15)**

---

## 1. What is backed up

| Component | Method | Excludes |
|---|---|---|
| MySQL database (Control Center schema, 19 tables) | `mysqldump --single-transaction --routines --triggers --quick` → gzip -9 | — |
| Control Center app files | tar of `current/` (code + config) | `vendor/`, `.env`, `storage/`, `bootstrap/cache/` |
| Corporate current release | recursive copy of `current/` (static files today; full Laravel release after cutover) | — |
| Manifest | `MANIFEST.sha256` over every staged file | the manifest itself |

## 2. Encryption and storage

- Archive: `tar | gpg --symmetric --cipher-algo AES256` →
  `/var/backups/<brand>/daily/<brand>-<UTC-timestamp>.tar.gz.gpg`
- Passphrase: generated once with `openssl rand -base64 32`, stored
  `0600` at `/etc/civolink/secrets/backup_passphrase.txt` (never printed/logged)
- Retention: newest **30** archives kept, rotated automatically
- Permissions: `umask 077` — archives `0600`, directory `0700`
- Integrity: script re-decrypts each archive to `/dev/null` after creation;
  `verify-restore.sh` additionally validates the manifest on demand

## 3. Scheduling and freshness

| Item | Value |
|---|---|
| Cron | `0 2 * * * /usr/local/bin/civolink-backup.sh >> /var/backups/<brand>/backup.log 2>&1` |
| Freshness marker | `last_success.epoch` written only on success |
| Gate | `check-backup-freshness.sh` — OK below 26 h, alert above |
| Monitoring | `civolink-monitor.sh` runs the freshness gate every 5 min and writes `ALERT: backup missing or stale` to `/var/log/civolink-monitor.log` |
| Restore drills | `verify-restore.sh` — isolated directory restore, **never touches production** |

## 4. Incident: backups silently failing 2026-11-18 → 2026-12-15 (RESOLVED)

- **Cause**: a UTF-8 BOM (`ef bb bf`) was prepended to the backup script on
  2026-11-18. The kernel could not honour the shebang, fell back to `sh`
  (dash), and dash aborted at line 57 (`< <(tar …)` — bash-only syntax)
  *after* staging but *before* writing the encrypted archive. Every 02:00 run
  failed identically; the freshness marker stayed at 2026-11-18 08:24:49 UTC.
- **Why it went unnoticed**: the monitor *did* alert every 5 minutes
  (`ALERT: backup missing or stale`) but cron discards monitor stdout — alerts
  were only visible by reading the monitor log.
- **Fix (2026-12-15 18:10 UTC)**: safety copy of the original script to the
  incident directory, BOM stripped, `bash -n` clean.
- **Verification (same minute)**:
  - manual run → `BACKUP SUCCESS` creating
    `<brand>-20261215-181034.tar.gz.gpg` (1 393 332 bytes, integrity verified)
  - `check-backup-freshness.sh` → `BACKUP_OK`
  - `verify-restore.sh` → **RESTORE TEST SUCCESS**: manifest PASS, dump gzip
    PASS, 19 `CREATE TABLE` statements, CC app files PASS, corporate files PASS
  - monitor → `MONITOR: ALL CHECKS OK`

## 5. Current archive inventory (2026-12-15 18:11 UTC)

| Archive | Date | Size |
|---|---|---|
| `<brand>-20261118-082255.tar.gz.gpg` | 2026-11-18 | 1.4 MB |
| `<brand>-20261118-082449.tar.gz.gpg` | 2026-11-18 | 1.4 MB |
| `<brand>-20261215-181034.tar.gz.gpg` | 2026-12-15 | 1.4 MB |

Plus point-in-time dumps under `/var/backups/<brand>_cc/` (SQL, pre-migrate /
pre-disclosure) and nginx config snapshot
`/var/backups/nginx-<brand>-20261128T191127Z.tar.gz`.

## 6. Recovery procedures

### 6.1 Verify a backup exists (any time, read-only)

```bash
bash /usr/local/bin/check-backup-freshness.sh
bash /usr/local/bin/verify-restore.sh          # isolated full drill
```

### 6.2 Restore the database (destructive — requires owner approval)

```bash
PASS=/etc/civolink/secrets/backup_passphrase.txt
A=/var/backups/<brand>/daily/<brand>-<ts>.tar.gz.gpg
D=$(mktemp -d)
gpg --batch --decrypt --passphrase-file "$PASS" "$A" | tar -C "$D" -xf -
# review first:
zcat "$D"/<brand>_*.sql.gz | grep -c 'CREATE TABLE'
# execute ONLY after approval and a fresh mysqldump of the current DB:
mysql -uroot <brand>_cc < "$D"/<brand>_*.sql.gz   # after zcat to plain file
```

### 6.3 Restore application files (non-destructive to current release)

```bash
# extract to a NEW release dir, then flip the current symlink (atomic):
gpg --batch --decrypt --passphrase-file "$PASS" "$A" | tar -C /var/www/<site>/releases/<ts> -xf -
# relink shared/.env + shared/storage, chown, health-check, then:
ln -sfn /var/www/<site>/releases/<ts> /var/www/<site>/current.tmp && mv -T …/current.tmp …/current
```

Prefer the delivered `deploy-laravel-release.sh` / `rollback-laravel-release.sh`
for the symlink mechanics.

### 6.4 What was NOT tested here

Actual restoration over production is **intentionally never performed** by
this audit; drills run isolated (`verify-restore.sh` creates and deletes its
own directory under `/var/backups/`). Full DB restore remains an owner-approved
break-glass procedure (§6.2).

## 7. Known limitations (F-05)

1. **Local-only storage** — all archives live on the same 38 GB disk as
   production. Recommended: nightly `rsync`/rclone of `daily/` to object
   storage or a second host (owner decision; no paid service without approval).
2. **Passphrase co-located** — if the disk is lost, archives and passphrase are
   lost together. Recommended: escrow a copy of the passphrase with the owner.
3. **No point-in-time DB recovery** — daily dumps only; binlog archiving not
   enabled.
4. **Drill cadence** — `verify-restore.sh` exists but is not scheduled.
   Recommended: weekly cron (`0 4 * * 1`) appending to `backup.log`.
