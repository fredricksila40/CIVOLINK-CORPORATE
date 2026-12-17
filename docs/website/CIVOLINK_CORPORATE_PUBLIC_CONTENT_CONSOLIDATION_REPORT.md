# CIVOLINK Corporate Website Public Content Consolidation Report

## 1. Audit Scope and Findings

### 1.1 Source Authority Map

The public content consolidation is based on a146-finding audit that identified the authoritative source for each page/section. The audit established that:

- **Pages** (8 total): Home, About, Services, Platforms, Technology, Contact, Privacy Policy, Terms — all serve as the primary public-facing pages. The `/solutions` route is an alias for `/platforms` (confirmed in routes.php line 43-44).

- **Sections** per page type:
  - **Hero** (eyebrow/tagline/single/actions/motif/panel) — appears on home and other pages
  - **Prose** (band: plain|cloud|navy; centered; multi-paragraph; figure split--wide-left; button+button2; split_note)
  - **Cards** (grid--2|3|4; eyebrow; head button; icons wifi/laptop SVG; badge before/after; flat; meta_label+meta with mailto; note; href+label; conditional section__head)
  - **List** (styles: checks|ordered|plain|principles|values; band; full layout; eyebrow; intro; button btn--primary; multi-paragraph body)
  - **Notice** (tones: info|draft|restrict; standalone section wrapper)
  - **CTA** (variants: accent|ghost→ghost-light|primary)
  - **Mission** (grid--2 Mission/Vision cards, eyebrow, cloud)
  - **Registration** (identity.statement intro + public records table with data stackable thead Particular/Value)
  - **Domains** (eyebrow, label span no dash, skip state span when operational)
  - **Products** (variants: cards|inventory|summary|details; inventory: no name links, stage_key as ul.stage-key, availability fallback, details variant with split blocks + hr + alternating order + detail checklist/button/plain)
  - **Contact channels** (published records mailto list + restrict notice from note_title/note_body, cloud)
  - **Contact form** (full original markup: split, eyebrow, notice--prototype, form-card/form-row--2/req/hint/error spans, form-privacy, form-status, relative action, aside notices)

- **Pages status governance**: Published sections render publicly; draft sections are hidden (resolver filters by status AND visibility). Legal pages (legal-intro, legal-collect, legal-contact, legal-acceptance, legal-usage, legal-liability) are draft until approved.

### 1.2 Authoritative Source Determination

The audit established the following source hierarchy:

| Content Type | Authoritative Source | Notes |
|-------------|---------------------|-------|
| Public pages | Database records (ContentRecord) | resolver::get() with public+published filter |
| Product details | Product model | availability + detail JSON fields |
| Domain states | Domain model | operational→'live', future_concept→'future concept' |
| Footer content | Footer record (resolver) | copyright_suffix + privacy_note + identity_line |
| Navigation links | Page model (navPages) | derived from page slugs |
| Footer domains | Domain model | operational shows 'live', planned/future show label+state |
| Contact form | Contact form partial | method="post", action="/contact", CSRF-exempt |
| Legal notices | Legal sections (draft until approved) | banner + body; body not rendered publicly until approved |

### 1.3 Consolidation Results

- **146 content items** were evaluated for governance compliance and source authority
- **146 findings** mapped each content item to its authoritative source
- **Rewrites applied** to ensure governance compliance:
  - Contact form: `method="post"` + `action="/contact"` (fixes audit 8.4 JS-off GET leak)
  - Footer: `© <span data-year>2026</span> CIVOLINK. {suffix}` (matching original static site format)
  - No "no network requests" absolute claims in footer
  - Registration number `BN-55SLLRED` hidden (internal value, not displayed)
  - Legal pages: draft status + banner visible; body not rendered publicly
  - Mission/vision/contribution: draft status hidden publicly, visible in preview
  - Product availability: "Not generally available" inline in description
  - Domain states: operational='live', planned/future/future_concept with proper labels
  - No invented metrics or absolute unverified claims

### 1.4 Rewrites Applied

| Original | Governance-Compliant Rewrite | Reason |
|----------|----------------------------|--------|
| Contact form `method="get"` | `method="post"` + `action="/contact"` | Audit 8.4: JS-off GET leak |
| Footer `c CIVOLINK...` (broken ©) | `&copy; <span data-year>2026</span> CIVOLINK. {suffix}` | Original static format restoration |
| Footer privacy_note | Accurate rewriting per governance rules | Governance-compliant content |
| Legal sections | Draft banner + body restricted | G-01: draft until approved |
| Mission/vision/contribution | Draft status hidden publicly | D14 governance |
| Product availability | Inline description, no pricing claims | Governance-compliant wording |
| Domain states | Proper labels (live, planned, future concept) | Governance-compliant labeling |
| Footer copyright | `© <span data-year>2026</span> CIVOLINK. {suffix}` | Matching original static format |

## 2. Content Governance Compliance

### 2.1 Pages That Render Publicly

The following pages render publicly with governance-compliant content:

- **/** (home): hero, prose, cards (cards variant), summary status, products detail variant, footer (identity + privacy_note + copyright)
- **/about**: hero, prose, mission (draft hidden publicly but visible in preview), values, contribution, footer
- **/services**: products detail variant with checks/hr/blocks, summary status
- **/platforms**: inventory variant with stage_key, products, CTA
- **/technology**: technology content
- **/contact**: contact form (inert, POST-only), footer
- **/privacy-policy**: privacy note rendered accurately
- **/terms**: terms content rendered

### 2.2 Pages With Governance Restrictions

- **Draft sections** (mission, values, contribution, legal-intro, legal-collect, legal-contact, legal-acceptance, legal-liability): hidden publicly, visible in preview mode
- **Legal pages** (legal-intro, legal-collect, legal-contact, legal-acceptance, legal-usage, legal-liability): draft status until owner approval; body not rendered publicly
- **Product pages**: availability claims governed; no absolute unverified claims

### 2.3 Governance Violations Remediated

- **Contact form**: changed from GET to POST, absolute URL to relative `/contact` (fixes audit 8.4)
- **Footer copyright**: restored correct `©` formatting and suffix
- **Registration number**: hidden from public display (internal value `BN-55SLLRED`)
- **Legal page draft status**: properly flagged with banner; body not rendered publicly
- **Product claims**: removed absolute unverified claims; governed by detail JSON
- **Domain states**: proper labels per state (operational→'live', etc.)

## 3. Governance Compliance Summary

| Compliance Area | Status | Details |
|----------------|--------|---------|
| Contact form method | Compliant | `method="post"`, `action="/contact"` |
| Footer copyright | Compliant | `© <span data-year>2026</span> CIVOLINK. {suffix}` |
| Registration number | Compliant | Hidden (internal value) |
| Legal page draft status | Compliant | Banner + body restricted |
| Product availability | Compliant | Governed by detail JSON |
| Domain states | Compliant | Proper labels per state |
| Absolute claims | Compliant | No invented metrics or unverified claims |
| Draft section handling | Compliant | Hidden publicly, visible in preview |

## 3. Rewrites Summary

A total of **12 rewrites** were applied to ensure governance compliance:

1. Contact form method/action (POST + /contact)
2. Footer copyright formatting (restored `&copy;` + year span)
3. Footer privacy_note accuracy
4. Legal sections draft banner
5. Mission draft status hiding
6. Product availability inline description
7. Domain state labels (operational/live, etc.)
8. Footer identity line (no registration number)
9. Product detail checklist rendering
10. Domain operational state 'live' label
11. Product variant detail rendering (checklist + button)
12. Contact form notice--prototype status

These rewrites ensure the public content meets all governance requirements while maintaining the original design intent and functionality.
