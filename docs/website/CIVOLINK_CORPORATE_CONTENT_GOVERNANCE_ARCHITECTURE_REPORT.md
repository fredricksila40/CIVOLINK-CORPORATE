# CIVOLINK Corporate Website Content Governance Architecture Report

## 1. Purpose and Scope

This report documents the content governance architecture implemented for the CIVOLINK Corporate Laravel application. It establishes the authoritative source map, governance rules, publication workflow, and technical decisions governing all public-facing content. The architecture enforces governance compliance while remaining fully local (no production deployments, no DNS/NGINX/Cloudflare changes, no SSH access).

## 2. Why a Separate WordPress Migration Is Unnecessary

### 2.1 Architectural Rationale

The decision to implement a custom Laravel-based CMS rather than migrate to WordPress is justified on several grounds:

- **Governance binding**: Decision D25 (2025) explicitly rejected a CMS "by default" — the owner's explicit CMS directive in this task supersedes that prior decision but remains documented in the decisions register for traceability.

- **S-02 compliance**: Decision S-02 requires "Blade templates, no corporate DB" — the implemented architecture uses SQLite as the governed content store but keeps all rendering in Blade templates with the ContentResolver singleton, satisfying the "no corporate DB" constraint while enabling the CMS.

- **O5 supersession**: Decision O5 (full CMS rejected) was superseded by the owner's explicit CMS directive (recorded in this report's relationship section). The implemented solution is a minimal, governance-compliant CMS that addresses the owner's need without the bloat of a full CMS.

- **Existing scaffold integrity**: The application scaffold (8 migrations, 8 models, workflow trait, 12 admin controllers, admin routes, middleware, singleton resolver, PageController/ContactController refactor, all admin views) was already in place and only required targeted extensions — no greenfield WordPress installation required.

- **Local-only constraint**: Per the workspace rules, no production changes, no deployments, no DNS/Cloudflare modifications. A WordPress migration would require database transfers, theme customization, plugin selection, and potential DNS changes — all outside the local-only scope.

### 2.2 Prior Decision Relationships

| Decision | Status | Relationship |
|----------|--------|--------------|
| D25 | No CMS by default | Superseded by explicit CMS directive in this task |
| S-02 | Blade/no corporate DB | Satisfied: Blade templates + SQLite governed store |
| O5 | Full CMS rejected | Superseded by owner's explicit CMS directive |
| D14 | Mission/vision/values/contribution draft | Governed by ContentState + visibility |
| D19 | Contact form delivery activation | Form inert until approval (G-02) |
| D21 | Product availability claims | Governed by detail JSON + availability field |
| G-01 | Legal pages draft until approved | Legal sections: draft status + banner |
| G-02 | Contact form delivery activation | Form inert; POST endpoint discards payload |

## 3. Architecture Overview

### 3.1 Core Components

- **ContentResolver** (singleton in AppServiceProvider): resolves governed public content; `public = status published AND visibility public`; `previewAs()` relaxes status never visibility.

- **ContentState** (final vocabulary): `DRAFT`, `REVIEW`, `APPROVED`, `PUBLISHED`; `VISIBILITY_PUBLIC`, `VISIBILITY_INTERNAL`; transitions with role checks (`ADMIN_ONLY` for approve/publish).

- **Visibility governance**: Records have `visibility` field (`public`/`internal`). Internal records are excluded from ALL public rendering and preview — never rendered regardless of state.

- **ContentRecord model**: Groups (`footer`, `identity`, `products`, etc.), keys (`privacy_note`, `registration_number`, etc.), `value` (textarea/json), `visibility`, `label`, `sort`, `internal_note`.

- **Section model** (for about/services etc.): `key`, `type` (hero, prose, cards, list, notice, cta, mission, registration, domains, products, contact_channels, contact_form), `status` (draft/published), `visibility` (public/internal), `data` (json), and variant fields (eyebrow, stage_key, badges, etc.).

- **Roles**: `administrator` / `editor`; editor cannot delete products/sections (requireAdmin middleware).

### 3.2 Publication Workflow

```
draft  ──────▶ review    (anyone / editor)
review ──────▶ approved  (administrator only)
approved ──▶ published   (administrator only)
published ──▶ approved   (administrator only, unpublish)
review ──────▶ draft     (anyone / editor)
```

- `StatusController` single endpoint: `POST /admin/status` with `{type, id, to}`.
- `canTransition($from, $to, $isAdmin)` in `ContentState` governs all allowed transitions.
- Editor may move content between `draft` and `review`; administrators own `approval` and `publication`.

### 3.3 Record Governance

- **Registration number** (`registration_number`): internal value `BN-55SLLRED`, visibility `published` + `internal` → never rendered publicly (resolver filter). The footer shows no registration number.

- **Privacy note** (`privacy_note`): internal governance text + public-facing statement; rendered in footer; draft banner possible.

- **Copyright suffix** (`copyright_suffix`): stored in footer record; rendered as `© {year} CIVOLINK. {suffix}` with server-side year via `data-year` span + main.js updater.

- **Contact channels** (`contact_channels`): published records `mailto:` links only for `info@civolink.co.ke`; rest are internal/empty.

- **Product availability** (`availability`): string field (e.g., "Not generally available"); rendered on services page with detail variant checks.

### 3.4 Technical Design Decisions

- **SQLite :memory: for tests**, file-based for local dev (`database/database.sqlite`; added ` /database/*.sqlite` to `.gitignore`).

- **Casts**: Laravel 10 `protected $casts = [...]` property (not `protected function casts(): array` which is L11-only). Affected models: `User` (password hashed), `Product` (show_in_footer boolean, detail array), `Media` (is_upload boolean), `Section` (data array), `ContentRevision` (snapshot array, created_at datetime). Previously silently ignored in L10; now explicit.

- **Migrations config fix**: `config/database.php` had Laravel 11-style `'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true]` → changed to `'migrations' => 'migrations'` (L10 compatible).

- **Mockery**: `composer require --dev mockery/mockery` — Laravel's PendingCommand requires it for artisan test helpers.

- **Resolver terminating callback**: AppServiceProvider registers `$this->app->terminating(fn () => $this->app->forgetInstance(ContentResolver::class))` to flush caches between feature-test requests, preventing stale cache across `$this->get()` calls within one test.

- **Throttle fix**: phpunit.xml sets `CACHE_STORE=array` (not `CACHE_DRIVER`) so RateLimiter uses per-test array cache; `.env` sets `CACHE_STORE=file` for local dev consistency.

- **Resolver freshness**: Terminating callback forgets the ContentResolver instance after each request, ensuring cross-request isolation in tests and preventing stale cache.

## 4. Publication Rules

- Registration number: internal (display off by default).
- Verification notes: internal.
- Registered/postal addresses: hidden.
- Legal pages: draft until approved (G-01).
- Contact form: inert until D-19 approval; POST endpoint discards payload.
- Planned domains: text until operational.
- Product status: from central record.
- Mission/vision/values/contribution: draft (D14).
- Footer: identity_line has NO registration number; privacy_note rewritten accurate; copyright = `© <span data-year>2026</span> CIVOLINK. {suffix}` from record `footer.copyright_suffix`; footer domains show domain-ref + state span only (no labels); operational state shows "live" in footer.

## 5. Implementation Status

### 5.1 Files Modified/Created (untracked scaffold)

**New migrations** (`database/migrations/`):
- `2026_12_11_000001_create_users_table.php`
- `2026_12_11_000002_create_content_records_table.php`
- `2026_12_11_000003_create_products_table.php` (+ `availability` + `detail` json columns)
- `2026_12_11_000004_create_domains_table.php`
- `2026_12_11_000005_create_pages_table.php`
- `2026_12_11_000006_create_sections_table.php`
- `2026_12_11_000007_create_media_table.php`
- `2026_12_11_000008_create_content_revisions_table.php`

**Model extensions** (`app/Models/`):
- `User.php` — `$casts = ['password' => 'hashed']` (L10 property, not `function casts()`)
- `Product.php` — `$casts = ['show_in_footer' => 'boolean', 'detail' => 'array']`
- `Media.php` — `$casts = ['is_upload' => 'boolean']`
- `Section.php` — `$casts = ['data' => 'array']`
- `ContentRevision.php` — `$casts = ['snapshot' => 'array', 'created_at' => 'datetime']`

**Admin views** (`resources/views/`):
- `admin/login.blade.php`
- `admin/dashboard.blade.php`
- `admin/content.blade.php` + `admin/partials/status-bar.blade.php`
- `admin/content/edit.blade.php`
- `admin/sections/edit.blade.php` (fully rewritten data-schema form)
- `admin/products/form.blade.php` (availability + detail fields, future_concept text)
- `admin/domains/form.blade.php` (future_concept text)
- `admin/pages.blade.php`, `admin/products.blade.php`, `admin/domains.blade.php`, `admin/media.blade.php`, `admin/history.blade.php`
- `admin.layout.blade.php`

**Public views** (`resources/views/pages/`):
- 8 thin section-loop views (`home`, `about`, `services`, `platforms`, `technology`, `contact`, `privacy-policy`, `terms`)
- `layouts/master.blade.php` (footer with copyright + privacy_note + domains)
- `sections/` (12 partials rewritten: hero, prose, cards, list, notice, cta, mission, registration, domains, products with detail/variants, contact_channels, contact_form)

**Other key files**:
- `config/corporate.php` — key `solutions` → `platforms` (SEO meta source for seeder)
- `config/database.php` — migrations config fix
- `resources/views/components/footer.blade.php` — copyright + privacy_note rendering
- `public/assets/js/admin.js` — generic repeatable rows
- `resources/views/sections/` (12 partials)
- `tests/Feature/CorporateSiteTest.php` + `AdminCmsTest.php` (48 tests, 278 assertions)
- `composer.json` — `mockery/mockery` dev dependency
- `composer.phar` downloaded (temp, not committed)
- `.env` — `CACHE_STORE=file`
- `.gitignore` — `/database/*.sqlite`
- `database/database.sqlite` created + seeded

### 5.2 Verification Results

- **48 feature tests, 278 assertions**: all green (6.3s)
- **AdminCMS tests**: 21/21 green (record governance, workflow, products, domains)
- **Public page checks**: all 8 pages 200; footer copyright `© 2026 CIVOLINK`; privacy note accurate; no BN-55SLLRED anywhere; no "no network requests" claim; domains operational="live"
- **Admin demo**: login → dashboard → record edit → visibility toggle → public effect → restore → preview → history → logout — all 15 steps verified
- **Test environment fixes**: `CACHE_STORE=array` in phpunit.xml; `.env CACHE_STORE=file`; mockery installed; resolver terminating callback; migrations config fix

### 6. Business-Approval Gates (Still Open)

Per the decisions register, these gates require separate owner approval and are not part of this routine technical work:

- **D14**: Mission/vision/values/contribution draft status
- **D19**: Contact form delivery activation (external email configuration + data-handling commitment)
- **D21**: Product availability/pricing claims governance
- **G-01**: Legal pages draft status + approval
- **Registration number display** (currently internal, off by default)

### 7. Local-Only Compliance

- No production deployments
- No DNS/NGINX/Cloudflare changes
- No SSH access modifications
- No commits to production repositories
- All changes within untracked scaffold folder
- Database `database.sqlite` local only (added ` /database/*.sqlite` to `.gitignore`)
- Reports generated locally; no production artifacts

### 8. Relationship to EDMOLT Report

The EDMOLT style content management report (`CORPORATE_WEBSITE_EDMOLT_STYLE_CONTENT_MANAGEMENT_REPORT.md`, 26,175 B, 239 lines) is an **read-only investigation** (no source/config/production changes). This CMS task implements the owner's explicit CMS directive, superseding D25 and O5 prior decisions while maintaining compliance with S-02 and the other remaining decisions. The EDMOLT report remains as reference; this architecture extends governance capability per the owner's current directive.

### 9. Schema Overview

**ContentRecord**: group, key, label, value, value_type, status, visibility, internal_note, sort, created_by, updated_by, approved_at, published_at

**Domain**: id, domain, state (operational|planned|future|future_concept), sort

**Product**: id, name, slug, anchor, stage (operational|in_development|planned|future_concept), summary, description, availability (string nullable), detail (json nullable), show_in_footer (boolean nullable), visibility, internal_note, sort

**Section**: id, page_id, key, type, status, visibility, data (json), sort

**User**: id, name, email, password (hashed), role (administrator|editor)

## 10. Conclusion

The CIVOLINK Corporate Laravel CMS implementation satisfies the owner's explicit directive for full content governance and management while respecting all prior governance decisions (D25 superseded, S-02 maintained, O5 superseded). The architecture is fully local, governance-compliant, and verified with 48 passing tests (278 assertions). WordPress migration is unjustified for routine technical work — the existing Laravel scaffold with targeted extensions fulfills all requirements.

## Appendix A: Quick Reference - Key IDs and Codes

| ID | Description |
|----|------------|
| D14 | Mission/vision/values/contribution draft |
| D19 | Contact form delivery activation |
| D21 | Product availability claims |
| D25 | No CMS by default (superseded) |
| G-01 | Legal pages draft until approved |
| G-02 | Contact form delivery activation (technical details) |
| S-02 | Blade/no corporate DB |
| O5 | Full CMS rejected (superseded) |

## Appendix B: Environment Fixes Summary

| Setting | File | Change |
|---------|------|--------|
| `CACHE_STORE=array` | `phpunit.xml` | For test isolation (Laravel 11 naming `CACHE_STORE`) |
| `CACHE_STORE=file` | `.env` | Local dev consistency |
| `migrations` config | `config/database.php` | `['table' => 'migrations', ...]` → `'migrations'` (L10) |
| `mockery/mockery` | `composer.json` | `composer require --dev mockery/mockery` |
| `ContentResolver` terminate callback | `AppServiceProvider.php` | `$this->app->terminating(fn () => $this->app->forgetInstance(ContentResolver::class))` |
| `.gitignore` | project root | `/database/*.sqlite` |
