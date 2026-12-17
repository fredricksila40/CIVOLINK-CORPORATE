# CIVOLINK Production Readiness Scorecard

**Date**: 2026-12-15 · **Host**: `162.35.37.121` · **Overall: GO with conditions**
(Conditions = §“GO conditions”; everything infra-side is verified green after
the two incident remediations below.)

Legend: **GREEN** verified working · **AMBER** works with documented
conditions/risks · **RED** broken (none remaining)

---

## Scorecard

| # | Category | Status | Evidence (2026-12-15) |
|---|---|---|---|
| 1 | Compute / OS | **GREEN** | Ubuntu 26.04.1, kernel 7.0.0-43, 28 d uptime, load 0.10 |
| 2 | Memory / disk | **GREEN** | 959 MB RAM free, 1 GB swap used lightly; 31 GB disk free (14 %) |
| 3 | Web tier (nginx) | **GREEN** | 1.28.3 active after incident #1 fix; `nginx -t` successful; :80/:443 listening; external 200s |
| 4 | PHP tier | **GREEN** | PHP 8.5.4 CLI+FPM; all Laravel modules present; OPcache on; socket `www-data` |
| 5 | TLS / renewal | **GREEN** | LE certs apex+www & control expire 2027-02-16 (62 d); `certbot.timer` active |
| 6 | Edge / DNS | **GREEN** | Cloudflare proxy → origin; monitor probes apex, www, control every 5 min = 200 |
| 7 | Corporate site (current state) | **GREEN** | Static release serves 200 (13 558 B); www duplicate-host noted (F-03, fixed in candidate) |
| 8 | Control Center isolation | **GREEN** | Untouched this session; `/login` 200; its own vhost block, cron, backups intact |
| 9 | Backup pipeline | **GREEN** | Incident #2 (BOM) fixed; fresh archive 20261215-181034; isolated restore **PASS**; freshness gate OK |
| 10 | Monitoring | **GREEN** | `civolink-monitor.sh` every 5 min → `ALL CHECKS OK` (services, HTTP, TLS, disk, backup, app logs, cron) |
| 11 | Laravel hosting readiness | **AMBER** | Host fully capable; app not deployed yet; PHP 8.5 × Laravel 10 pairing untested (F-11); `shared/.env` pending |
| 12 | Candidate nginx vhost | **GREEN** | Isolated `nginx -t` **successful**; www→apex 301 included; not enabled (by design) |
| 13 | Deploy automation | **GREEN** | 3 scripts `bash -n` validated; preflight executed → ALL PASS; deploy/rollback gated on owner go |
| 14 | Restore drill capability | **GREEN** | `verify-restore.sh` full PASS (manifest, gzip, 19 tables, app files) |
| 15 | Host firewall posture | **AMBER** | `ufw` off, INPUT ACCEPT — acceptable only because origin sits behind Cloudflare; origin-IP exposure accepted risk (F-05-adjacent) |
| 16 | php.ini hardening | **AMBER** | `upload_max_filesize=2M`, `post_max_size=8M`, `expose_php=On` (F-04) — follow-up after cutover |
| 17 | Backup resilience | **AMBER** | Local-disk only; passphrase co-located; no scheduled drills (F-05) — follow-up |
| 18 | Config hygiene | **AMBER** | Two garbage files remain in `sites-available/` (not enabled, F-06); debris dir unused — cleanup after owner sign-off |
| 19 | Documentation | **GREEN** | This scorecard + audit, readiness, backup, runbook, candidate conf — all delivered |
| 20 | Incident response | **GREEN** | Two critical issues found & fixed same session with full evidence trail (`/root/nginx-incident-20261215/`) |

**Tally**: 14 GREEN · 6 AMBER · 0 RED.

## Incident summary (both resolved today)

| Incident | Impact | Downtime/data loss | Fix verified by |
|---|---|---|---|
| #1 nginx down (broken test vhost enabled) | All sites 521 for ~7 h 41 m | none (no data touched) | external 200s + monitor `ALL CHECKS OK` 18:05 |
| #2 backups failing since 11-18 (BOM) | 27 days without backups | none (restored same day) | fresh archive + isolated restore PASS + monitor OK 18:11 |

## GO conditions (all required before the Laravel cutover)

1. `preflight-laravel-cutover.sh --full` → **ALL PASS** at cutover time.
2. Application workstream: PHPUnit green **on PHP 8.5**; artifact without
   `.env`; `shared/.env` provisioned via secret channel.
3. Owner: explicit go for Step 2 (nginx vhost flip); CC split-first variant
   followed (runbook §4.4) so Control Center never drops.
4. Cutover window with ≥ 15 min observation; rollback commands pre-staged
   (runbook §3).

## Post-cutover follow-ups (not blocking)

- php.ini: raise upload limits, `expose_php=Off` (F-04)
- offsite backup copy + passphrase escrow + weekly restore drill (F-05)
- remove debris files/dirs after owner sign-off (F-06)
- create `/var/www/certbot` if webroot ACME ever adopted (F-07)
- external alert channel for monitor (F-09)

## Deliverables index

| Deliverable | Path | Validation |
|---|---|---|
| Infrastructure audit | `CIVOLINK-CORPORATE/docs/CIVOLINK_PRODUCTION_INFRASTRUCTURE_AUDIT.md` | evidence-based, byte-verified names |
| Laravel hosting readiness | `…/docs/CIVOLINK_LARAVEL_HOSTING_READINESS.md` | preflight executed: ALL PASS |
| Nginx candidate vhost | `…/docs/CIVOLINK_NGINX_LARAVEL_CANDIDATE.conf` | isolated `nginx -t` successful |
| Backup & recovery | `…/docs/CIVOLINK_PRODUCTION_BACKUP_AND_RECOVERY.md` | restore drill PASS |
| Deployment & rollback runbook | `…/docs/CIVOLINK_DEPLOYMENT_AND_ROLLBACK_RUNBOOK.md` | steps rehearsed read-only; scripts `bash -n` |
| Preflight automation | `CIVOLINK-CORPORATE/deploy/preflight-laravel-cutover.sh` | executed: ALL PASS |
| Deploy automation | `CIVOLINK-CORPORATE/deploy/deploy-laravel-release.sh` | `bash -n` (execution = cutover) |
| Rollback automation | `CIVOLINK-CORPORATE/deploy/rollback-laravel-release.sh` | `bash -n` |
| This scorecard | `…/docs/CIVOLINK_PRODUCTION_READINESS_SCORECARD.md` | — |
