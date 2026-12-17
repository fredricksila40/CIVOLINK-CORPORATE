# CIVOLINK Post-Cutover Housekeeping Report

**Date:** 2026-12-17
**Scope:** spelling verification, clean baseline commit + push, CI pipeline bring-up, production read-only verification, final status — for the live Laravel corporate site (`CIVOLINK-CORPORATE`, repo `fredricksila40/CIVOLINK-CORPORATE`, branch `main`).
**Result:** COMPLETE — no spelling defects found; baseline pushed and CI green on the pushed commit.

---

## 1. Spelling verification (ground rule)

Brand spelling is defined by character codes, not visual inspection: **correct = `0x63,0x69,0x76,0x6f,0x6c,0x69,0x6e,0x6b`** → `civolink` (o-variant, **zero** letter `p`; verified programmatically: `p-count=0`, `o-count=1`). Typo variants: p-variant (insert `0x70` after `0x6f`), i-variant (`civilink`), e-variant. Uppercase `CIVOLINK` is always safe. The i-variant `civilink.co.ke` appears only as a legacy server path (`/var/www/civilink.co.ke/`) and is **never** "corrected".

| Check | Result |
|---|---|
| `docs/CIVOLINK_LARAVEL_PRODUCTION_CUTOVER_REPORT.md` | o-variant ×35, p-variant ×0, i-variant ×0, e-variant ×0 — clean |
| `docs/CIVOLINK_DEPLOYMENT_AND_ROLLBACK_RUNBOOK.md` | o-variant ×15, all typo variants ×0 — clean |
| Production `sites-enabled` (all enabled vhosts) | p=i=e=0 — clean |
| Production `.env` `APP_URL` (name/presence only) | p-count=0 — clean |
| Live DNS + HTTP (this session) | apex resolves (`172.67.171.99`) and returns 200; p-variant → `NO RESOLUTION` / `000` |

**No fixes were required anywhere** — local docs and production were already consistent with the ground rule.

## 2. Clean baseline commit and push

- Git identity present: `Fredrick Sila <fredricksila40@gmail.com>`.
- Staged by **explicit path list only** (no `-A`): the 10 named post-cutover docs, 3 deploy scripts, application scaffold (`artisan`, `composer.json`, `composer.lock`, `phpunit.xml`, `.env.example`, `.gitignore`, `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `tests/`, `storage/`) and `.github/workflows/ci.yml` — **151 files**.
- Pre-commit secret review of the full staged diff: **no secret values**. The only key-shaped material is the intentional test `APP_KEY` in `phpunit.xml` (Laravel testing convention). No `.env`, `*.sqlite`, `vendor/`, or logs staged.
- Commit: **`f14c83ccf9b6c3e55de3b2a1ca41788c3f4ea289`** — `Record verified Laravel v2 corporate baseline with CI pipeline` (151 files changed, 18 039 insertions(+)).
- Push: `dd88687..f14c83c  main -> main` — remote updated; `git status -sb` shows `main...origin/main` in sync (re-verified this session).
- 18 untracked working documents were **intentionally left out** of the commit (see §6).

## 3. CI pipeline

Created `.github/workflows/ci.yml` (53 lines):

```yaml
name: CI

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]

permissions:
  contents: read

jobs:
  tests:
    name: PHPUnit (PHP ${{ matrix.php }})
    runs-on: ubuntu-latest
    strategy:
      fail-fast: false
      matrix:
        php: ['8.5']

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup PHP ${{ matrix.php }}
        uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php }}
          extensions: mbstring, xml, ctype, json, dom, sqlite3, pdo_sqlite, tokenizer, fileinfo, curl
          coverage: none

      - name: Get Composer cache directory
        id: composer-cache
        run: echo "dir=$(composer config cache-files-dir)" >> "$GITHUB_OUTPUT"

      - name: Cache Composer dependencies
        uses: actions/cache@v4
        with:
          path: ${{ steps.composer-cache.outputs.dir }}
          key: ${{ runner.os }}-php${{ matrix.php }}-composer-${{ hashFiles('composer.lock') }}
          restore-keys: |
            ${{ runner.os }}-php${{ matrix.php }}-composer-

      - name: Install dependencies
        run: composer install --no-interaction --prefer-dist --no-progress

      - name: Prepare isolated testing environment
        run: |
          cp .env.example .env
          php artisan key:generate --force

      - name: Run test suites (Unit + Feature, isolated sqlite :memory:, no production credentials)
        run: php vendor/bin/phpunit
```

Design decisions: `php vendor/bin/phpunit` (not `php artisan test` — the app has an `app/test` collision, not a dependency); isolated `sqlite :memory:` + generated test key; no production credentials; `permissions: contents: read`; composer cache keyed on `composer.lock`.

**Local CI-equivalent run:** composer is not on PATH on this host, so `composer.lock` was JSON-validated instead of a local install; `php vendor/bin/phpunit` → **OK (48 tests, 278 assertions)**, PHP 8.2.35, ~45 s.

**GitHub Actions:** run **`50000485317`** on commit `f14c83c` — `completed / success`, workflow `CI`, job **PHPUnit (PHP 8.5)**: `Tests: 48, Assertions: 278, Deprecations: 1` (created 2026-12-17T07:24:51Z).

## 4. Production read-only verification (housekeeping window)

- Corporate apex: HTTP 200; live DNS resolves; typo variants do not resolve.
- Control Center: HTTP 200 on `/login` (pre-deploy state; it was subsequently deployed under a separate explicit mandate — §5).
- No production files were modified during housekeeping; verification was read-only.

## 5. Control Center checklist — superseded

The original housekeeping checklist item ("CC deployment on hold pending acceptance") was **explicitly lifted** by the owner's later deployment mandate. The CC deployment from accepted baseline `c783165` was executed the same day and succeeded (release `20261217-133405-cc-c783165`, health gate PASSED, corporate isolation byte-verified). Full evidence: **`CIVOLINK-CONTROL-CENTER/docs/CIVOLINK_CONTROL_CENTER_PRODUCTION_DEPLOYMENT_REPORT.md`**. The CC checklist item is therefore recorded as *done via the deployment mandate*, not via this housekeeping track.

## 6. Final status (re-verified this session)

- `git status` (staged/modified): **clean** — zero staged, zero modified; `HEAD = f14c83c`, `main` in sync with `origin/main`.
- Untracked, intentionally not committed (18): `CIVOLINK_CORPORATE_COMPLETION_REPORT.md`, `check_content.php`, and `docs/website/` working documents (`CORPORATE_*` series ×14 incl. `_NEW` variants, `HTML_TO_PHP_MIGRATION_STATUS_AUDIT.md`, `test_editor.txt`).
- CI green on the pushed baseline; production spelling clean; both live sites returning 200.

## 7. Follow-ups

1. Owner decision on the 18 untracked working documents (commit as docs batch, archive, or delete) — `check_content.php` and `test_editor.txt` look like scratch tooling.
2. CI reports **1 deprecation** (PHP 8.5 run) — benign, worth a look when convenient.
3. CC repo: commit the deploy-tooling repairs (CRLF, classifier, unit lookup, `bootstrap/cache`, exec bits) and clean working-tree junk (`output*.txt`, `*.bak`, `*.new`, `deploy/local-fixes/`) — see CC deployment report §11.
4. Provide dedicated `CC_HEALTH_USER*` test accounts so CC health gates can run authenticated/isolation checks.

---
*Generated 2026-12-17. Evidence sources: this session's git/Actions/DNS commands, housekeeping run logs from 2026-12-17 morning, and the live server checks cited above.*
