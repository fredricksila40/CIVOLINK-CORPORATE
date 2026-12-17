# CIVOLINK Laravel Hosting Readiness

**Date**: 2026-12-15 · **Host**: `162.35.37.121` · **Verdict: READY WITH CONDITIONS**

This document assesses whether the production host can serve the accepted
CIVOLINK Corporate Laravel release, and lists the exact checks required before
the application workstream deploys. All statements are execution-verified on
2026-12-15 (see `CIVOLINK_PRODUCTION_INFRASTRUCTURE_AUDIT.md` for evidence).

---

## 1. Host capability vs Laravel requirements

| Requirement | Host state | Verdict |
|---|---|---|
| PHP ≥ 8.1 (Laravel 10: `^8.2`) | PHP **8.5.4** CLI + FPM only (in composer range `>=8.2 <9.0`) | PASS* |
| php extensions: mbstring, openssl, PDO, tokenizer, xml, ctype, json, fileinfo | all present | PASS |
| php extensions: bcmath, curl, dom, zip, sodium, intl, gd, pdo_mysql | all present | PASS |
| PHP-FPM running, socket reachable | `php8.5-fpm` active; `/run/php/php8.5-fpm.sock` (`srw-rw---- www-data`) | PASS |
| nginx fronting PHP | nginx 1.28.3 active, `nginx -t` successful | PASS |
| HTTPS passed to app | `fastcgi.conf` sets `HTTPS $https if_not_empty` + `REQUEST_SCHEME $scheme` | PASS |
| OPcache | enabled | PASS |
| `memory_limit` | `-1` (unlimited) | PASS |
| TLS certificates | LE covers apex + www, expires 2027-02-16 (62 d); renewals via `certbot.timer` | PASS |
| Disk headroom | 31 GB free (14 % used) | PASS |
| RAM headroom | 959 MB available + 1 GB swap on a light-traffic host | PASS |

\* PASS with condition: the accepted artifact targets `laravel/framework ^10.0`
on `php ^8.2`; the host runs **PHP 8.5.4** — composer-valid but an untested
pairing (Laravel 10 is past upstream support). The application workstream must
run its test suite against PHP 8.5 before cutover (F-11).

## 2. Current corporate site state

- Live docroot `/var/www/civolink.co.ke/current` →
  `releases/20261214…`-style **static HTML release** (`20261124-185300-site-utf8fix`):
  no `artisan`, no `public/index.php`, no `.env`.
- nginx vhost `sites-enabled/civolink` serves it as static files — this is the
  configuration that must remain live until the Laravel cutover.
- The accepted Laravel artifact exists locally at
  `E:\Documents\VS\production-releases\civolink-co.ke\release-20261211-accepted\`
  and contains `artisan`, `public/index.php`, `composer.lock`, `vendor/` (31
  top-level packages), `storage/` — **and a `.env` file that must not ship**
  (see §5).

## 3. Shared layout expected at cutover

The Control Center release on this host demonstrates the layout the corporate
app should adopt (observed, not modified):

```
/var/www/<site>/
├── current -> releases/<timestamp>          # atomic symlink
├── releases/<timestamp>/{artisan,public,config,…,vendor}
│   ├── .env         -> ../shared/.env       # created at deploy
│   └── storage      -> ../shared/storage    # created at deploy
└── shared/{.env,storage/}
```

Preflight status today: `shared/storage` **exists and is writable**;
`shared/.env` **absent** (WARN — must be provisioned before cutover).

## 4. Candidate nginx vhost

`docs/CIVOLINK_NGINX_LARAVEL_CANDIDATE.conf` provides:

- HTTP→HTTPS for apex + www; **www→apex 301** (fixes duplicate-host F-03)
- Laravel `try_files … /index.php?$query_string`; only `^/index\.php$`
  executes; all other `.php` → 404; hidden files denied (`.well-known` open)
- Same LE certs, security headers, utf-8 charset as the live static vhost
- PHP-FPM via `unix:/run/php/php8.5-fpm.sock`

Validation evidence: isolated `nginx -t -c /tmp/nginx-cand/nginx.conf`
(sites-enabled include redirected to a temp tree) → **test is successful**;
live `nginx -t` still successful; live `sites-enabled/` unchanged.

## 5. Artifact conditions (must be satisfied by the application workstream)

1. Rebuild/verify on PHP 8.5 (host has no 8.2): run the PHPUnit suite with the
   host's PHP version locally before packaging.
2. **Strip `.env` from the tarball** (or rely on the deploy script's forced
   relink to `shared/.env` — belt and braces: do both).
3. Include `vendor/` built with `composer install --no-dev` and the committed
   `composer.lock`.
4. Provide the production `.env` content for `shared/.env` through the
   established secret channel (never in git, never printed by scripts).
5. Confirm `config:cache`/`route:cache`/`view:cache` warm up cleanly under
   PHP 8.5 (the deploy script does this and logs warnings).

## 6. Exact pre-deployment checks (required before deploy)

Runnable as one command (read-only, exit 0 = go):

```bash
bash preflight-laravel-cutover.sh          # ~5 s
bash preflight-laravel-cutover.sh --full   # + isolated restore test (~10 s)
```

The script asserts, in order:

1. Backup freshness marker < 26 h (`check-backup-freshness.sh`)
2. Latest encrypted archive exists in `/var/backups/<brand>/daily/`
3. (`--full`) isolated restore test passes (`verify-restore.sh`)
4. Services active: nginx, php8.5-fpm, mysql, cron, certbot.timer
5. php-fpm socket present in `/run/php/`
6. Every LE cert ≥ 14 days from expiry
7. ≥ 1 GB free disk
8. Corporate app dir found by structure (owner ≠ root), `current` resolves
9. `shared/.env` exists (existence only), `shared/storage` writable, `releases/` present
10. Live `nginx -t` passes; report `sites-enabled` contents
11. Isolated candidate `nginx -t` passes (if test tree present)
12. MySQL reachable as root (`SELECT 1` — read-only)
13. Monitor's last run = `ALL CHECKS OK`

Last execution 2026-12-15 18:20 UTC: **ALL PASS** (only WARN: `shared/.env`
absent — provision at cutover).

## 7. Post-deployment smoke checks (immediately after cutover)

```bash
# origin-direct (bypasses Cloudflare DNS)
curl -sSf --resolve civolink.co.ke:443:127.0.0.1 https://civolink.co.ke/ -o /dev/null && echo APEX_OK
curl -sSI --resolve www.civolink.co.ke:443:127.0.0.1 https://www.civolink.co.ke/ | grep -i '^location'   # expect apex 301
curl -sSf --resolve control.civolink.co.ke:443:127.0.0.1 https://control.civolink.co.ke/login -o /dev/null && echo CC_OK
# public via edge
curl -sSf https://civolink.co.ke/ -o /dev/null && echo EDGE_OK
# negative tests
curl -sS -o /dev/null -w '%{http_code}\n' --resolve civolink.co.ke:443:127.0.0.1 https://civolink.co.ke/.env   # expect 404/403
curl -sS -o /dev/null -w '%{http_code}\n' --resolve civolink.co.ke:443:127.0.0.1 https://civolink.co.ke/vendor/autoload.php  # expect 404
tail -5 /var/log/civolink-monitor.log   # expect ALL CHECKS OK on next 5-min run
```

(Hostnames above use the verified on-disk spelling; construct commands from
`ls /var/www/` output on the host if in doubt.)

## 8. Residual gaps and owners

| Gap | Owner | When |
|---|---|---|
| PHP 8.5 × Laravel 10 test run | application workstream | before packaging |
| `shared/.env` provisioning | application workstream + owner secrets channel | at cutover |
| www→apex 301 activation | infra (candidate vhost) | at cutover |
| php.ini upload limits / `expose_php` (F-04) | infra, after cutover | scheduled follow-up |
| Offsite backup copy (F-05) | infra | scheduled follow-up |
