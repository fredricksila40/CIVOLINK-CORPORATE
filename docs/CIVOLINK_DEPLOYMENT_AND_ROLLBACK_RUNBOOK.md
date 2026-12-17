# CIVOLINK Deployment and Rollback Runbook

**Date**: 2026-12-15 · **Target**: `162.35.37.121` (root SSH) · **Status: PREPARED, NOT EXECUTED**

This runbook covers the corporate Laravel cutover only. The Control Center has
its own, separate lifecycle — **do not touch** `sites-enabled/civolink`'s
Control Center block, `/var/www/control.civolink.co.ke/`, or its database.

**Spellings**: every on-disk name below uses the byte-verified brand spelling
(`c-i-v-o-l-i-n-k`). Before running any command, confirm against
`ls /var/www/ /etc/nginx/sites-enabled/ /usr/local/bin/` on the host.

---

## 0. Roles

| Role | Owns |
|---|---|
| Application workstream | artifact, tests (PHP 8.5), production `.env` content, G-01/G-02 items |
| Infrastructure (this workstream) | vhost candidate, preflight, deploy/rollback scripts, verification |
| Owner | approval to activate (cutover go/no-go), secret channel, break-glass DB restore |

## 1. Preconditions (go/no-go gate)

```bash
bash /usr/local/bin/preflight-laravel-cutover.sh --full   # copy from deploy/ if absent
# → "=== preflight result: ALL PASS ===" and exit 0
```

Additionally confirm, manually:

1. Artifact received on host, e.g. `/root/release-<id>.tar.gz` with SHA256
   matching the build machine's value.
2. `shared/.env` provisioned (existence only; never `cat` it).
3. Application workstream sign-off: PHPUnit green **on PHP 8.5**, G-01/G-02
   decisions not required for deploy.
4. Owner gives cutover go (the only irreversible step is the nginx vhost flip;
   everything is otherwise one-command reversible).

## 2. Deploy sequence (cutover)

### Step 1 — deploy the release (auto-rollback on health failure)

```bash
bash /root/deploy-laravel-release.sh /root/release-<id>.tar.gz
# log: /var/log/civolink-deploy.log   (append-only)
```

What it does: backup-freshness gate → disk gate → tarball sanity → extract to
`releases/<UTC-ts>/` → relink `shared/.env` + `shared/storage` → ownership
`civolink-www:www-data` (falls back to `www-data`) → warm
config/route/view caches → **atomic** `current` flip → origin-direct HTTPS
health check → auto-rollback to the previous release if health fails → prune
keep-5.

> At this point the site still serves the **static** vhost (root is
> `current/`, which now contains `public/` — static pages are at
> `current/public/`, so the site may 404 on `/` until Step 2; keep the window
> short).

### Step 2 — nginx vhost flip (the activation step; requires owner go)

```bash
# 2a. stage the validated candidate (byte-identical to docs/CIVOLINK_NGINX_LARAVEL_CANDIDATE.conf)
cp /root/CIVOLINK_NGINX_LARAVEL_CANDIDATE.conf /etc/nginx/sites-available/civolink-laravel-v2

# 2b. enable candidate, disable static vhost (both reversible)
ln -s /etc/nginx/sites-available/civolink-laravel-v2 /etc/nginx/sites-enabled/civolink-laravel-v2
mv /etc/nginx/sites-enabled/civolink /root/nginx-incident-20261215/static-vhost.disabled-symlink

# 2c. test, then reload (never restart without -t)
nginx -t && systemctl reload nginx
```

If `nginx -t` fails: undo 2b (`mv` the static symlink back, `rm` the new one)
— no reload happened, live traffic unaffected.

### Step 3 — verification (within 60 s)

```bash
curl -sSf --resolve <apex>:443:127.0.0.1 https://<apex>/ -o /dev/null && echo APEX_OK
curl -sSI --resolve www.<apex>:443:127.0.0.1 https://www.<apex>/ | grep -i '^location:'   # → https://<apex>/
curl -sSf --resolve control.<apex>:443:127.0.0.1 https://control.<apex>/login -o /dev/null && echo CC_OK
curl -sS -o /dev/null -w '%{http_code}\n' --resolve <apex>:443:127.0.0.1 https://<apex>/.env    # 404/403
curl -sS -o /dev/null -w '%{http_code}\n' --resolve <apex>:443:127.0.0.1 https://<apex>/vendor/autoload.php  # 404
# public edge:
curl -sSf https://<apex>/ -o /dev/null && echo EDGE_OK
```

(`<apex>` = the verified apex hostname from `ls /etc/letsencrypt/live/`.)

### Step 4 — observe

```bash
tail -f /var/log/civolink-monitor.log    # next 5-min cycle must be ALL CHECKS OK
tail -20 /var/log/nginx/civolink-laravel-error.log
tail -20 /var/log/civolink-deploy.log
```

Observe ≥ 15 minutes before declaring success. Confirm the owner-visible pages
in a browser (home, platforms, services, contact GET, sitemap.xml, robots.txt).

## 3. Rollback

### 3.1 App-only rollback (vhost unchanged)

```bash
bash /root/rollback-laravel-release.sh              # → previous release
bash /root/rollback-laravel-release.sh <release>    # → explicit release
```

### 3.2 Full rollback (restore static site + static vhost)

```bash
# nginx back:
mv /root/nginx-incident-20261215/static-vhost.disabled-symlink /etc/nginx/sites-enabled/civolink
rm -f /etc/nginx/sites-enabled/civolink-laravel-v2
nginx -t && systemctl reload nginx

# app back (or simply leave current/ pointing at the last static release):
bash /root/rollback-laravel-release.sh <static-release-name>
```

Static release name: `readlink /var/www/<site>/current` before cutover
(e.g. `releases/20261124-185300-site-utf8fix`).

### 3.3 Break-glass

- nginx config snapshots: `/var/backups/nginx-<brand>-*.tar.gz`
- full encrypted backup + isolated drill: see
  `CIVOLINK_PRODUCTION_BACKUP_AND_RECOVERY.md` §6
- DB restore: owner-approved only (runbook §6.2 of the backup doc)

## 4. Invariants (never violate)

1. `nginx -t` before every reload; never `systemctl restart nginx` for config
   changes.
2. Never enable a vhost symlink that has not passed isolated `nginx -t`
   (incident #1 root cause).
3. Never edit files under `sites-available/` in place during a cutover — stage
   new filenames; keep disabled symlinks in `/root/nginx-incident-<date>/`.
4. Control Center block inside `sites-enabled/civolink` (apex file) — when
   the static vhost is disabled in Step 2b, **the Control Center block goes
   with it** because it lives in the same file. Therefore Step 2 must instead
   use this safe variant if CC must stay up without interruption:

   ```bash
   # recommended: split CC into its own file FIRST (zero-downtime, one-time)
   # (extract the control.<apex> server blocks into sites-available/civolink-cc,
   #  nginx -t, ln -s into sites-enabled, reload — CC keeps serving)
   # then disable the static apex file as in Step 2b.
   ```

   Verify CC after every reload (`CC_OK` check above).
5. No database migrations from this runbook.
6. No `.env` in any tarball committed or transferred; never print `.env`.
7. Keep `/root/nginx-incident-<date>/` until the owner signs off.

## 5. Automation inventory (delivered, validated)

| Script | Purpose | Validation performed |
|---|---|---|
| `deploy/preflight-laravel-cutover.sh` | 13-group go/no-go gate (read-only) | `bash -n` + **executed**: ALL PASS (2026-12-15 18:20 UTC) |
| `deploy/deploy-laravel-release.sh` | release deploy, atomic flip, health-gated auto-rollback | `bash -n` only — execution is the cutover itself |
| `deploy/rollback-laravel-release.sh` | manual release rollback with health check | `bash -n` only |
| `docs/CIVOLINK_NGINX_LARAVEL_CANDIDATE.conf` | candidate vhost | isolated `nginx -t` **successful**; live config untouched |

Scripts were transferred to `/tmp/` for validation during the audit; deploy
them to `/root/` (or `/usr/local/bin/`) as part of cutover prep.

## 6. As-built: executed cutover procedure (2026-12-17, actual)

The production cutover was executed autonomously on 2026-12-17 (06:13–06:43 UTC) with
**GO-LIVE COMPLETE** results. This section records the procedure actually run, which
supersedes the planned steps above where they differ. Full evidence:
`E:\Documents\VS\CIVOLINK_LARAVEL_PRODUCTION_CUTOVER_REPORT.md`.

### 6.1 What actually differed from the plan

1. **Artifact had to be rebuilt twice.** The first staged tarball was incomplete
   (316 project files missing: migrations, seeders, models, views, `routes/api.php`,
   `routes/console.php`, tests, `public/assets/*`). The rebuilt v1 also lost
   `public/assets` because bsdtar's `--exclude=./assets` matches any path component;
   the final artifact (v2, SHA-256 `40666763…848BB`) was built without that exclude
   and diffed against the project: 0 missing / 0 forbidden.
2. **`php8.5-sqlite3` was installed** so the app could run on the host's only PHP
   (8.5.4) with an app-local SQLite database, keeping the release fully isolated
   from the Control Center MySQL instance.
3. **The test suite must run without `config:cache`.** A production config cache
   bakes `APP_ENV=production` and re-enables CSRF, which fails `AdminCmsTest` with
   419s. As-built sequence: `config.php` moved aside → `php vendor/bin/phpunit`
   (48/48 green, 274 assertions on PHP 8.5) → `config:cache` rebuilt.
4. **CC vhost was split out before disabling the static file.** The Control Center
   server blocks were extracted verbatim from `sites-available/<brand>` into
   `sites-available/<brand>-cc` (python brace-matching parser; blocks unchanged),
   because CC shared the static site's file. Enablement order: add `<brand>-cc` +
   `<brand>-laravel-v2` symlinks → remove static `<brand>` symlink → `nginx -t`
   (auto-rollback on failure) → `systemctl reload` → atomic `current` flip.
5. **Old release got an additive `public/` shim** (`index.html` + `assets` copied)
   so the new vhost (docroot `current/public`) kept serving the old static site
   during the reload→flip window — zero user-visible outage.
6. **Sitemap/robots edited in the staged release** (not in git): removed the
   privacy-policy and terms `<url>` blocks (8→6); appended
   `Disallow: /privacy-policy` and `Disallow: /terms`.
7. **Candidate vhost gained two blocks before install:**
   `location ^~ /admin { return 404; }` (CMS never exposed) and exact-match 404s
   for `/privacy-policy` and `/terms` (unpublished until owner approval).
8. **Monitor patched** (`/usr/local/bin/<brand>-monitor.sh`, original saved as
   `.bak-pre-laravel-cutover`): the www health check now accepts the intended
   canonical `301 → apex` instead of requiring 200, and the recent-error watch now
   scans `/var/www/*/shared/storage/logs` (all app roots, including corporate).
9. **ACME renewal is unaffected**: both certs use `authenticator = nginx`
   (certbot nginx plugin), so the new port-80 block needs no webroot challenge
   location; `certbot.timer` remains active.
10. **Backups bracketing the switch**: pre `…061315…tar.gz.gpg` (1.45 MB) and
    post `…064301…tar.gz.gpg` (46.9 MB, now includes the Laravel release), both
    integrity-verified.

### 6.2 Verification gates actually passed

| Gate | Result |
|---|---|
| `preflight-laravel-cutover.sh` (pre and post) | ALL PASS (23 checks) |
| Server test suite on PHP 8.5 (inside release) | 48/48, 274 assertions, exit 0 |
| Origin acceptance (51 checks: pages, 7 legacy 301s single-hop, sitemap/robots, headers/canonical, assets, inert contact, 6 negatives, hygiene, CC sha-baseline) | all pass |
| External acceptance through Cloudflare (31 checks, system CA) | 31/31 PASS |
| Control Center baseline (302 → /login, body SHA-256) | identical pre/post |
| `nginx -t` before/after reload | successful |
| Monitor (patched) | ALL CHECKS OK, exit 0 |
| Variant sweep of enabled configs + report | p=i=e=0 (o-variant only) |

### 6.3 Rollback (as-built inputs, unchanged from §4)

Static vhost file `sites-available/<brand>` and both `.bak-*` copies were preserved;
`releases/20261124-185300-site-utf8fix` is intact; the pre-switch backup restores
full prior state. Revert = re-enable static symlink, remove the two new symlinks,
`nginx -t && reload`, atomic flip of `current` back (see report §6 for the exact
commands). Rollback was not needed.
