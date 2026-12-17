# CIVOLINK Production Infrastructure Audit

**Date**: 2026-12-15
**Host**: `162.35.37.121` (`vps3839679.trouble-free.net`)
**Access**: root SSH (key auth, BatchMode verified)
**Scope**: read-only audit + two infrastructure-level remediations (documented below)
**Boundary respected**: no production activation, no DNS/firewall changes, no DB
migrations, no Control Center modification, no G-01/G-02 requests.

---

## 1. Execution evidence — incident #1: nginx outage (RESOLVED)

| Item | Value |
|---|---|
| Failure detected | 2026-12-15 10:18:22 UTC (`nginx.service` failed, `nginx -t` rejected config) |
| Outage duration | ~7 h 41 m (10:18 → 17:59 UTC) |
| Symptom | External HTTPS/HTTP for apex, www and Control Center returned **Cloudflare 521** (origin down); no listeners on :80/:443 |
| Root cause | `sites-enabled/civolink-laravel-test` symlink (created 2026-12-14 19:25) → `sites-available/civolink-laravel`, whose HTTP-redirect server block contained **stringified PowerShell output** instead of nginx syntax: `if (System.Management.Automation.Internal.Host.InternalHost = www.civolink.co.ke)` and `return 301 https://host;` (lines 40–46) |
| Corroborating debris | `sites-available/civilink` (spelling-variant file, written 2026-12-15 10:14) contains the same PowerShell garbage; **not enabled**, left in place |
| Remediation (17:59–18:01 UTC) | Moved only the broken symlink to `/root/nginx-incident-20261215/civolink-laravel-test.disabled-symlink` (fully reversible; `sites-available` file untouched) → `nginx -t` **successful** → `systemctl start nginx` → `active`, listeners on :80/:443 restored |
| Verification | Origin-direct curls: apex 200, www 200, HTTP→HTTPS 301, `control.civolink.co.ke/login` 200; external `Invoke-WebRequest`: apex 200 (13 558 B), www 200, CC login 200; `wifi.` = designed 503 holding page |
| Detection corroboration | `/var/log/civolink-monitor.log` shows the monitor catching the failure and confirming recovery (`MONITOR: ALL CHECKS OK` at 18:05 UTC) |
| Incident artifacts | `/root/nginx-incident-20261215/` (before-state listing, disabled symlink, timestamps, pre-fix backup script copy) |

**Lesson**: never enable an untested vhost symlink; candidate configs must pass an
isolated `nginx -t` first (procedure delivered in the runbook).

## 2. Execution evidence — incident #2: backups failing since 2026-11-18 (RESOLVED)

| Item | Value |
|---|---|
| Symptom | `last_success.epoch` frozen at **2026-11-18 08:24:49 UTC** (27 days stale); `daily/` had only 2 archives; monitor raised `ALERT: backup missing or stale` every 5 minutes |
| Root cause | UTF-8 **BOM (`ef bb bf`) prepended** to `/usr/local/bin/civolink-backup.sh` (file edit on 2026-11-18). Kernel could not honour `#!/usr/bin/env bash`, fell back to `sh` (dash), which died at line 57 on the bash-only process substitution `< <(tar …)` — after staging but **before creating the encrypted archive** |
| Evidence | `head -c3` = `efbbbf` (all other scripts `23212f`); backup.log shows daily `Syntax error: redirection unexpected` + `#!/usr/bin/env: not found` at every 02:00 run |
| Remediation (18:10 UTC) | Safety copy → `/root/nginx-incident-20261215/civolink-backup.sh.pre-bom-fix`; `sed` BOM strip; `bash -n` OK |
| Verification | Manual run: **BACKUP SUCCESS** → `civolink-20261215-181034.tar.gz.gpg` (1 393 332 B, integrity verified); freshness `BACKUP_OK`; isolated restore test **SUCCESS** (manifest PASS, gzip PASS, 19 `CREATE TABLE`, CC app files PASS, corporate files PASS); monitor `MONITOR: ALL CHECKS OK` |

## 3. Production baseline (verified 2026-12-15)

### Platform
| Component | Value |
|---|---|
| OS | Ubuntu 26.04.1 LTS, kernel 7.0.0-43-generic x86_64 |
| Uptime / load | 28 days, load 0.10 |
| RAM | 1 642 MB total, 959 MB available, 1 023 MB swap (259 MB used) |
| Disk `/` | 38 GB total, 4.9 GB used, **31 GB free (14 %)** |
| Host firewall | `ufw` inactive; iptables INPUT ACCEPT — exposure is via **Cloudflare proxy only** (no origin IP allow-listing) |

### Web / PHP tier
| Component | Value |
|---|---|
| nginx | 1.28.3 (Ubuntu), systemd unit, `nginx -t` **successful** (live + isolated candidate) |
| PHP | **8.5.4 only** (CLI + FPM); no 8.2 present |
| PHP-FPM | `php8.5-fpm.service` active; pool `www-data`; socket `/run/php/php8.5-fpm.sock` (`srw-rw---- www-data`) |
| Modules | bcmath, calendar, ctype, curl, dom, exif, fileinfo, filter, gd, gettext, hash, intl, json, libxml, mbstring, mysqli, openssl, pcntl, PDO, pdo_mysql, Phar, posix, random, Reflection, session, SimpleXML, sockets, sodium, SPL, tokenizer, xml, xmlreader, xmlwriter, xsl, Zip, Zlib + Zend OPcache (enabled) |
| php.ini notes | `memory_limit=-1`, `upload_max_filesize=2M`, `post_max_size=8M`, `expose_php=On` |

### TLS / DNS
| Item | Value |
|---|---|
| Certs (LE ECDSA) | `civolink.co.ke` (apex + www) and `control.civolink.co.ke`, both expire **2027-02-16 (62 days)** |
| Renewal | `certbot.timer` active (next 2026-12-16 10:37 UTC); `certbot` cron.d present |
| Edge | Cloudflare-proxied A records → 162.35.37.121 |

### Document roots (byte-verified names)
| Path | Owner | State |
|---|---|---|
| `/var/www/civolink.co.ke/` | `civolink-www:www-data` | **live corporate** — `current → releases/20261124-185300-site-utf8fix`, static HTML only (no artisan, no `.env`) |
| `/var/www/civilink.co.ke/` (spelling-variant debris) | root | old static release `20261117-000000-site-initial`, unused |
| `/var/www/control.civolink.co.ke/` | root | Control Center, full Laravel **13.42.0**, `current → releases/20261117-000000-cc-initial` |
| `/var/www/html/` | root | Ubuntu default, unused |

### Nginx vhosts
| sites-enabled | points to | state |
|---|---|---|
| `civolink` | `sites-available/civolink` | healthy — corporate static block (root `/var/www/civolink.co.ke/current`) + Control Center Laravel block + certbot HTTP redirects |
| `civolink-subdomains` | `sites-available/civolink-subdomains` | healthy — 503 holding pages for wifi/biashara/docs/accounts (edge TLS at Cloudflare) |
| *(removed this session)* `civolink-laravel-test` | `sites-available/civolink-laravel` | **broken file, disabled** (incident #1) |

### Automation inventory
| Schedule | Job |
|---|---|
| every minute | `cd /var/www/control.civolink.co.ke/current && php artisan schedule:run` (Control Center lifecycle) |
| daily 02:00 | `/usr/local/bin/civolink-backup.sh` → `/var/backups/civolink/` (encrypted, 30-day retention) |
| every 5 min | `/usr/local/bin/civolink-monitor.sh` → `/var/log/civolink-monitor.log` |
| hourly (systemd) | certbot renew via `certbot.timer` |
| `/usr/local/bin/` | `check-backup-freshness.sh`, `verify-restore.sh`, `civolink-maintenance.sh`, `civolink-maint-dispatch.sh` (SSH forced-command allowlist) |

## 4. Findings register

| # | Severity | Finding | Status |
|---|---|---|---|
| F-01 | **Critical** | nginx outage from broken enabled test vhost (incident #1) | **Resolved** — symlink disabled, production restored |
| F-02 | **Critical** | Backups silently failing 27 days (BOM, incident #2) | **Resolved** — BOM stripped, backup + restore verified |
| F-03 | High | No www→apex canonical redirect: `https://www.` serves content at both hosts (duplicate-content SEO risk) | Candidate vhost adds 301; activates at cutover |
| F-04 | Medium | PHP `upload_max_filesize=2M` / `post_max_size=8M` too low for future uploads; `expose_php=On` | Documented; php.ini change is a deliberate follow-up |
| F-05 | Medium | Backups are local-disk only (single point of failure); passphrase lives on the same host | Documented in backup doc; offsite copy recommended |
| F-06 | Low | `sites-available/civilink` + `civolink-laravel` contain PowerShell garbage (not enabled) | Left untouched (other workstream's in-progress files); runbook warns never to enable untested |
| F-07 | Low | `/var/www/certbot` referenced by subdomains vhost does not exist | Harmless today (no ACME via webroot); create if webroot method is adopted |
| F-08 | Low | Backup cron double-logs (script `tee` + cron `>> backup.log`) | Cosmetic |
| F-09 | Low | Monitor cron discards stdout — but script writes its own log; alerts visible only by reading `/var/log/civolink-monitor.log` | Acceptable; recommend external alert channel later |
| F-10 | Info | Prior report `CIVOLINK_CORPORATE_PRODUCTION_DEPLOYMENT_REPORT.md` (2026-12-11) states docroot `public_html/`, “PHP-FPM not active” — both now false | Documentation drift noted; this audit supersedes baseline claims |
| F-11 | Info | Accepted artifact targets `php ^8.2` / Laravel `^10.0`; host runs PHP **8.5.4 only** (in composer range but an untested pairing for Laravel 10) | Preflight + smoke test required before/after cutover (other workstream owns app tests) |

## 5. What was NOT done (by design)

- No vhost enabled, no nginx reload with new config, no symlink flips of `current/`
- No Control Center file, config, or database touched
- No DNS, firewall, or certbot changes; no migrations; no G-01/G-02 requests
- Candidate config validated **isolated** only (`nginx -t -c /tmp/nginx-cand/nginx.conf`)
- Deploy/rollback scripts syntax-checked only — never executed against production

## 6. Deliverables index

| File | Location |
|---|---|
| This audit | `CIVOLINK-CORPORATE/docs/CIVOLINK_PRODUCTION_INFRASTRUCTURE_AUDIT.md` |
| Hosting readiness + pre-deployment checks | `…/docs/CIVOLINK_LARAVEL_HOSTING_READINESS.md` |
| Candidate vhost (validated, not enabled) | `…/docs/CIVOLINK_NGINX_LARAVEL_CANDIDATE.conf` |
| Backup & recovery | `…/docs/CIVOLINK_PRODUCTION_BACKUP_AND_RECOVERY.md` |
| Deploy & rollback runbook | `…/docs/CIVOLINK_DEPLOYMENT_AND_ROLLBACK_RUNBOOK.md` |
| Readiness scorecard | `…/docs/CIVOLINK_PRODUCTION_READINESS_SCORECARD.md` |
| Preflight / deploy / rollback automation | `CIVOLINK-CORPORATE/deploy/*.sh` (3 scripts, `bash -n` validated; preflight executed read-only: ALL PASS) |
