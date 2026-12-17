<?php

namespace Database\Seeders;

use App\Models\ContentRecord;
use App\Models\Domain;
use App\Models\Media;
use App\Models\Page;
use App\Models\Product;
use App\Models\Section;
use App\Models\User;
use App\Support\ContentState;
use Illuminate\Database\Seeder;

/**
 * Authoritative governed content for the CIVOLINK corporate website.
 *
 * Governance rules encoded here (see docs/website/ reports):
 *  - registration number / entity status / dates / addresses are internal;
 *  - mission, vision, values and the contribution statement stay draft;
 *  - legal page bodies stay draft until owner approval (G-01);
 *  - contact channels publish only what has been confirmed (D19);
 *  - no placeholders, no invented metrics, no unapproved claims;
 *  - footer identity omits the registration number.
 */
class CorporateContentSeeder extends Seeder
{
    private User $admin;

    public function run(): void
    {
        $this->admin = User::query()->where('email', 'admin@civolink.co.ke')->firstOrFail();

        $this->seedRecords();
        $this->seedProducts();
        $this->seedDomains();
        $this->seedPagesAndSections();
        $this->seedMedia();
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                            */
    /* ------------------------------------------------------------------ */

    private function record(
        string $group,
        string $key,
        string $label,
        ?string $value,
        string $status,
        string $visibility,
        int $sort,
        string $type = 'text',
        ?string $note = null,
    ): ContentRecord {
        $record = new ContentRecord([
            'group' => $group,
            'key' => $key,
            'label' => $label,
            'value' => $value,
            'value_type' => $type,
            'status' => $status,
            'visibility' => $visibility,
            'internal_note' => $note,
            'sort' => $sort,
            'created_by' => $this->admin->id,
            'updated_by' => $this->admin->id,
        ]);

        if ($status === ContentState::PUBLISHED) {
            $record->approved_at = now();
            $record->published_at = now();
        }

        $record->save();

        return $record;
    }

    private function product(array $attributes): Product
    {
        $attributes['created_by'] = $this->admin->id;
        $attributes['updated_by'] = $this->admin->id;

        $product = new Product($attributes);

        if ($product->status === ContentState::PUBLISHED) {
            $product->approved_at = now();
            $product->published_at = now();
        }

        $product->save();

        return $product;
    }

    private function domain(array $attributes): Domain
    {
        $attributes['created_by'] = $this->admin->id;
        $attributes['updated_by'] = $this->admin->id;

        $entry = new Domain($attributes);

        if ($entry->status === ContentState::PUBLISHED) {
            $entry->approved_at = now();
            $entry->published_at = now();
        }

        $entry->save();

        return $entry;
    }

    private function page(string $slug, string $name, string $path, ?string $navLabel, int $navSort): Page
    {
        $page = new Page([
            'slug' => $slug,
            'name' => $name,
            'path' => $path,
            'nav_label' => $navLabel,
            'nav_sort' => $navSort,
            'meta_title' => config("corporate.pages.$slug.title"),
            'meta_description' => config("corporate.pages.$slug.description"),
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'created_by' => $this->admin->id,
            'updated_by' => $this->admin->id,
        ]);
        $page->approved_at = now();
        $page->published_at = now();
        $page->save();

        return $page;
    }

    private function section(
        Page $page,
        int $sort,
        string $key,
        string $type,
        ?string $title,
        ?string $body,
        array $data = [],
        string $status = ContentState::PUBLISHED,
        ?string $note = null,
    ): Section {
        $section = new Section([
            'page_id' => $page->id,
            'key' => $key,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
            'status' => $status,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort_order' => $sort,
            'internal_note' => $note,
            'created_by' => $this->admin->id,
            'updated_by' => $this->admin->id,
        ]);

        if ($status === ContentState::PUBLISHED) {
            $section->approved_at = now();
            $section->published_at = now();
        }

        $section->save();

        return $section;
    }

    /* ------------------------------------------------------------------ */
    /* Governed key/value records                                          */
    /* ------------------------------------------------------------------ */

    private function seedRecords(): void
    {
        // --- Corporate identity -------------------------------------
        $this->record('identity', 'statement', 'Brand statement',
            'CIVOLINK is a brand operated under CIVOLINK ENTERPRISES, a registered business name in Kenya.',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 1);

        $this->record('identity', 'tagline', 'Tagline',
            'CONNECTING IDEAS · BUILDING SOLUTIONS',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 2);

        // --- Registration (mostly internal by governance) -----------
        $this->record('registration', 'registered_name', 'Registered business name',
            'CIVOLINK ENTERPRISES',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 1);

        $this->record('registration', 'entity_type', 'Entity type',
            'Registered Business Name in Kenya',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 2);

        $this->record('registration', 'nature_of_business', 'Registered nature of business',
            'Provision of Wireless Internet and ICT Support Services',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 3);

        $this->record('registration', 'registration_number', 'Registration number',
            'BN-55SLLRED',
            ContentState::PUBLISHED, ContentState::VISIBILITY_INTERNAL, 4, 'text',
            'Retained internally: public display of the registration number is off by default and requires owner approval.');

        $this->record('registration', 'entity_status', 'Entity status',
            'ACTIVE',
            ContentState::PUBLISHED, ContentState::VISIBILITY_INTERNAL, 5, 'text',
            'Internal reference only (governance rule 8).');

        $this->record('registration', 'registration_date', 'Registration date',
            '26 June 2025',
            ContentState::PUBLISHED, ContentState::VISIBILITY_INTERNAL, 6, 'text',
            'Internal reference only (governance rule 8).');

        $this->record('registration', 'registered_address', 'Registered address',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_INTERNAL, 7, 'textarea',
            'Owner has not supplied an address. Hidden by default (rule 9 / D18); never rendered publicly.');

        $this->record('registration', 'postal_address', 'Postal address',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_INTERNAL, 8, 'text',
            'Requires separate owner approval (rule 10). Never rendered publicly.');

        $this->record('registration', 'verification_note', 'Verification note',
            'All registration particulars are owner-supplied and have not been checked against the official registration certificate.',
            ContentState::DRAFT, ContentState::VISIBILITY_INTERNAL, 9, 'textarea',
            'Rule 11: verification against the certificate is required before any wider publication.');

        // --- Contact channels ---------------------------------------
        $this->record('contact', 'general_email', 'Business email',
            'info@civolink.co.ke',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 1, 'email',
            'Confirmed public contact address (approved 2026-11-16).');

        $this->record('contact', 'sales_email', 'Sales',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_PUBLIC, 2, 'email',
            'Future channel — publish only when confirmed (D19). An address must never be invented.');

        $this->record('contact', 'support_email', 'Technical support',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_PUBLIC, 3, 'email',
            'Future channel — publish only when confirmed (D19).');

        $this->record('contact', 'phone', 'Telephone',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_PUBLIC, 4, 'phone',
            'Not yet confirmed (D19); inventing a number would be a false claim.');

        $this->record('contact', 'whatsapp', 'WhatsApp',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_PUBLIC, 5, 'phone',
            'Not yet confirmed (D19).');

        $this->record('contact', 'social', 'Social accounts',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_PUBLIC, 6,
            note: 'Not yet confirmed (D19).');

        $this->record('contact', 'hours', 'Support hours',
            null,
            ContentState::DRAFT, ContentState::VISIBILITY_PUBLIC, 7,
            note: 'Not yet confirmed (D19).');

        // --- Footer -------------------------------------------------
        $this->record('footer', 'brand_blurb', 'Footer blurb',
            'The public brand of CIVOLINK ENTERPRISES — independently engineered products, one coherent identity.',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 1, 'textarea');

        $this->record('footer', 'identity_line', 'Identity line',
            'CIVOLINK is a brand operated under CIVOLINK ENTERPRISES, a registered business name in Kenya.',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 2, 'textarea',
            'Registration number deliberately excluded from the public footer (governance default).');

        $this->record('footer', 'privacy_note', 'Privacy note',
            'No analytics, no advertising and no third-party requests. Only the session cookie needed to operate this site is set. The contact form is a prototype: messages are not delivered, stored or logged.',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 3, 'textarea',
            'Replaces the inaccurate legacy claim of "no network requests"; wording now matches actual behaviour.');

        $this->record('footer', 'copyright_suffix', 'Copyright suffix',
            'Planned domains are shown as text until each one exists.',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 4);

        // --- Disclosures --------------------------------------------
        $this->record('disclosure', 'analytics_statement', 'Analytics statement',
            'This website runs no analytics, no advertising and no third-party trackers.',
            ContentState::DRAFT, ContentState::VISIBILITY_PUBLIC, 1, 'textarea',
            'Draft: publish together with the approved privacy policy (G-01).');

        // --- Brand assets -------------------------------------------
        $this->record('brand', 'logo_primary', 'Primary logo path',
            'assets/logos/CIVOLINK_Primary.png',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 1);

        $this->record('brand', 'logo_mark', 'Mark logo path',
            'assets/logos/CIVOLINK_Mark.png',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 2);

        $this->record('brand', 'logo_alt', 'Logo alt text',
            'CIVOLINK',
            ContentState::PUBLISHED, ContentState::VISIBILITY_PUBLIC, 3);
    }

    /* ------------------------------------------------------------------ */
    /* Products                                                            */
    /* ------------------------------------------------------------------ */

    private function seedProducts(): void
    {
        $this->product([
            'name' => 'CIVOLINK WIFI',
            'slug' => 'civoli-wifi',
            'anchor' => 'civoli-wifi',
            'stage' => 'in_development',
            'summary' => 'Managed Wi-Fi hotspot connectivity: visitor login, paid access and router provisioning. In development — not presented as generally available.',
            'description' => 'CIVOLINK WIFI is a managed Wi-Fi hotspot platform: a customer login and payment flow, and secure provisioning for MikroTik routers. It is in development. It is not presented as generally available, and no pricing, coverage area, customer numbers or availability dates are published.',
            'availability' => 'Not generally available',
            'detail' => [
                'intro' => 'What “in development” means here:',
                'checklist' => [
                    'Engineering work exists and is ongoing',
                    'Not generally available — no availability claim',
                    'No published pricing, coverage or dates',
                    'Its own systems: portal, payments, provisioning',
                ],
                'button_href' => '/platforms#inventory',
                'button_label' => 'See it in the directory',
            ],
            'show_in_footer' => true,
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 1,
            'internal_note' => 'Development stage is evidence-based (active engineering project). Public wording avoids availability, pricing and coverage claims.',
        ]);

        $this->product([
            'name' => 'Biashara Flow',
            'slug' => 'biashara-flow',
            'anchor' => 'biashara-flow',
            'stage' => 'in_development',
            'summary' => 'A business management platform for groups, transactions, savings, loans and multi-business ventures. In development — no launch date or pricing is published.',
            'description' => 'Biashara Flow is a business management platform: groups and members, transactions, savings and loans with dual-authorization governance, multi-business ventures, payments, and a public storefront with M-Pesa checkout. It is in development, evidenced by an active engineering project with an automated test suite. No launch date, price list or availability claim is published.',
            'availability' => 'Not generally available',
            'detail' => [
                'intro' => 'What “in development” means here:',
                'checklist' => [
                    'An active engineering project with an automated test suite',
                    'Not generally available — no launch date published',
                    'No price list or availability claim',
                    'Its own application, backend and data — separate from CIVOLINK WIFI',
                ],
            ],
            'show_in_footer' => true,
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 2,
            'internal_note' => 'D21: public product listing and naming require owner confirmation. This listing is reversible; remove or reword it if confirmation is withheld.',
        ]);

        $this->product([
            'name' => 'Future products',
            'slug' => 'future-products',
            'anchor' => 'future-products',
            'stage' => 'planned',
            'summary' => 'New products join the brand only after individual approval. Nothing is announced before it exists.',
            'availability' => 'No product named, dated or promised',
            'detail' => [
                'text' => 'Future products are approved individually before they use the CIVOLINK brand. No future product is named, dated or promised here.',
            ],
            'show_in_footer' => true,
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 3,
        ]);

        $this->product([
            'name' => 'Construction technology',
            'slug' => 'construction-technology',
            'anchor' => null,
            'stage' => 'planned',
            'summary' => 'Technology support for construction businesses — a stated direction.',
            'availability' => 'No product announced',
            'show_in_footer' => false,
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 4,
            'internal_note' => 'Stated brand direction only; no product announced. Listed so the inventory stays complete.',
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Domains                                                             */
    /* ------------------------------------------------------------------ */

    private function seedDomains(): void
    {
        $this->domain([
            'domain' => 'civolink.co.ke',
            'label' => 'corporate website (this site)',
            'state' => 'operational',
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 1,
        ]);

        $this->domain([
            'domain' => 'wifi.civolink.co.ke',
            'label' => 'CIVOLINK WIFI',
            'state' => 'planned',
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 2,
        ]);

        $this->domain([
            'domain' => 'biashara.civolink.co.ke',
            'label' => 'Biashara Flow',
            'state' => 'planned',
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 3,
        ]);

        $this->domain([
            'domain' => 'docs.civolink.co.ke',
            'label' => 'documentation portal',
            'state' => 'future',
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 4,
        ]);

        $this->domain([
            'domain' => 'accounts.civolink.co.ke',
            'label' => 'central accounts',
            'state' => 'future_concept',
            'status' => ContentState::PUBLISHED,
            'visibility' => ContentState::VISIBILITY_PUBLIC,
            'sort' => 5,
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Pages and sections                                                  */
    /* ------------------------------------------------------------------ */

    private function seedPagesAndSections(): void
    {
        $home = $this->page('home', 'Home', '/', 'Home', 1);
        $about = $this->page('about', 'About', '/about', 'About', 5);
        $services = $this->page('services', 'Services', '/services', 'Services', 3);
        $platforms = $this->page('platforms', 'Our Platforms', '/platforms', 'Our Platforms', 2);
        $technology = $this->page('technology', 'Technology', '/technology', 'Technology', 4);
        $contact = $this->page('contact', 'Contact', '/contact', 'Contact', 6);
        $this->page('privacy-policy', 'Privacy Policy', '/privacy-policy', null, 0);
        $this->page('terms', 'Terms of Use', '/terms', null, 0);

        $this->seedHome($home);
        $this->seedAbout($about);
        $this->seedServices($services);
        $this->seedPlatforms($platforms);
        $this->seedTechnology($technology);
        $this->seedContact($contact);
        $this->seedLegal('privacy-policy');
        $this->seedLegal('terms');
    }

    private function seedHome(Page $page): void
    {
        $this->section($page, 1, 'hero', 'hero', 'CIVOLINK',
            'CIVOLINK is a technology and business brand. We provide wireless internet and ICT support, and we build independently engineered digital products — each standing on its own, presented under one identity.',
            [
                'eyebrow' => 'Technology & business brand',
                'tagline' => 'CONNECTING IDEAS · BUILDING SOLUTIONS',
                'motif' => true,
                'actions' => [
                    ['href' => '/services', 'label' => 'Explore our services', 'variant' => 'accent'],
                    ['href' => '/platforms', 'label' => 'See our platforms', 'variant' => 'ghost'],
                ],
            ]);

        $this->section($page, 2, 'ecosystem', 'cards', 'An ecosystem, not a monolith',
            'Products differ. The brand does not. Every platform under CIVOLINK keeps its own engineering, data and release cycle — the umbrella is a shared face, not a shared backend.',
            [
                'eyebrow' => 'Platform discovery',
                'button_href' => '/platforms',
                'button_label' => 'Full platform directory',
                'columns' => 3,
                'items' => [
                    [
                        'title' => 'CIVOLINK WIFI',
                        'badge' => 'In development',
                        'badge_class' => 'dev',
                        'body' => 'Managed Wi-Fi hotspot connectivity: visitor login, paid access and router provisioning. In development — not presented as generally available.',
                        'href' => '/services#civoli-wifi',
                        'label' => 'Service details',
                    ],
                    [
                        'title' => 'Biashara Flow',
                        'badge' => 'In development',
                        'badge_class' => 'dev',
                        'body' => 'A business management platform for groups, transactions, savings, loans and multi-business ventures. In development — no launch date or pricing is published.',
                    ],
                    [
                        'title' => 'Future products',
                        'badge' => 'Planned',
                        'badge_class' => 'planned',
                        'body' => 'New products join the brand only after individual approval. Nothing is announced before it exists.',
                        'href' => '/platforms#future-products',
                        'label' => 'How new products join',
                    ],
                ],
            ]);

        $this->section($page, 3, 'engineering', 'list', 'Built on choices we can defend',
            'We favour small, explicit systems over clever ones. Products stay independent. We publish status honestly — something is planned, in development or live, and we say which.',
            [
                'eyebrow' => 'Engineering',
                'band' => 'section--cloud',
                'style' => 'checks',
                'button_href' => '/technology',
                'button_label' => 'How we build',
                'items' => [
                    ['term' => 'Independent applications — no shared core that everything depends on'],
                    ['term' => 'Security boundaries and data ownership defined before features'],
                    ['term' => 'Status labels that match reality: planned, in development, or live'],
                    ['term' => 'No invented metrics, coverage, customers or dates — ever'],
                ],
            ]);

        $this->section($page, 4, 'independence', 'cards', 'A single brand over independent engineering',
            'CIVOLINK gives independently built products one coherent market face: one identity, one voice, one visual system — without merging the systems behind them. Shared branding never creates shared logins, shared databases or shared privileged access.',
            [
                'eyebrow' => 'Why CIVOLINK',
                'columns' => 2,
                'items' => [
                    [
                        'flat' => true,
                        'title' => 'One front door, separate rooms',
                        'body' => 'Customers and partners deal with one brand. Behind it, each product keeps its own infrastructure and responsibilities. A problem in one system does not become a problem in another.',
                    ],
                    [
                        'flat' => true,
                        'title' => 'Honest about status',
                        'body' => 'A product is planned, in development or live — and the label matches reality. Nothing on this site is described as available when it is not.',
                    ],
                ],
            ]);

        $this->section($page, 5, 'destinations', 'domains', 'Planned domain architecture',
            'These destinations are planned. They are shown as text, not links, until each one exists.',
            ['eyebrow' => 'Destinations']);

        $this->section($page, 6, 'cta', 'cta', 'Have a project, partnership or product question?',
            'Tell us what you need and we will take it from there.',
            [
                'actions' => [
                    ['href' => '/contact', 'label' => 'Contact CIVOLINK', 'variant' => 'accent'],
                    ['href' => '/services', 'label' => 'View services', 'variant' => 'ghost'],
                ],
            ]);
    }

    private function seedAbout(Page $page): void
    {
        $this->section($page, 1, 'hero', 'hero', 'About CIVOLINK',
            'CIVOLINK is the public brand of CIVOLINK ENTERPRISES, a registered business name in Kenya. One identity over independently engineered products.',
            [
                'eyebrow' => 'Corporate identity',
                'single' => true,
                'panel' => [
                    'heading' => 'Brand promise',
                    'items' => [
                        ['strong' => 'One brand', 'text' => 'over independent products'],
                        ['strong' => 'No shared databases, no shared security boundaries'],
                        ['strong' => 'Status labels that match reality'],
                    ],
                ],
            ]);

        $this->section($page, 2, 'what-civolink-is', 'prose', 'What CIVOLINK is',
            'CIVOLINK ENTERPRISES is a Kenyan technology business. Its registered nature of business is the provision of wireless internet and ICT support services. Under the CIVOLINK brand, independently engineered products — connectivity, business software and future digital products — are presented as one coherent market face.',
            [
                'eyebrow' => 'Identity',
                'figure' => [
                    'src' => 'assets/logos/CIVOLINK_Primary.png',
                    'alt' => 'CIVOLINK logo',
                    'caption' => 'CIVOLINK primary logo',
                    'width' => 356,
                    'height' => 110,
                ],
            ]);

        $this->section($page, 3, 'promise', 'prose', 'CONNECTING IDEAS · BUILDING SOLUTIONS',
            'The official CIVOLINK tagline. It is a promise about how we work — connecting ideas into working systems and building solutions that stand on their own — not a performance or uptime claim.',
            [
                'eyebrow' => 'Our promise',
                'band' => 'navy',
                'centered' => true,
            ]);

        $this->section($page, 4, 'mission', 'mission', 'Mission and vision', null,
            [
                'eyebrow' => 'Direction',
                'mission' => 'To deliver practical, independently engineered digital solutions that support connectivity, business operations and digital platforms — each standing on its own engineering while presenting one coherent market face.',
                'vision' => 'To be a credible Kenyan technology business with potential international reach, recognised for independently built products, transparent architecture and customer-focused service — without inflated claims or unverified achievements.',
            ],
            ContentState::DRAFT,
            'D14: draft wording awaiting owner confirmation. Hidden from the public site until approved.');

        $this->section($page, 5, 'values', 'list', 'What we hold to', null,
            [
                'eyebrow' => 'Values',
                'band' => 'section--cloud',
                'style' => 'values',
                'items' => [
                    ['term' => 'Independent engineering', 'detail' => 'Each product stands on its own; no inflated claims of shared infrastructure or shared capability'],
                    ['term' => 'One coherent face', 'detail' => 'Products differ, but the brand speaks with one voice and one visual system'],
                    ['term' => 'Practical, not hype', 'detail' => 'We promote what is built and true; we never invent metrics, coverage, customers or dates'],
                    ['term' => 'Honest about status', 'detail' => 'A product is planned, in development or live — and the label matches reality'],
                    ['term' => 'Respectful of legal identity', 'detail' => 'The registered entity is described accurately, never inflated into a company it is not'],
                ],
            ],
            ContentState::DRAFT,
            'D14: value terms are owner-supplied; the site wording is draft. Hidden until approved.');

        $this->section($page, 6, 'focus', 'prose', 'Where we focus',
            'CIVOLINK is positioned across ICT services, wireless internet and connectivity, business software, construction technology, business management systems, and future digital products.',
            [
                'eyebrow' => 'Positioning',
                'notice' => [
                    'title' => 'Distinction',
                    'tone' => 'info',
                    'body' => 'The registered nature of the business is the provision of wireless internet and ICT support services. The wider positioning areas are brand direction — where the brand is aimed — not claims about registered activities or services already delivered.',
                ],
            ]);

        $this->section($page, 7, 'organisation', 'prose', 'How we are organised',
            'CIVOLINK is the brand. CIVOLINK ENTERPRISES is the registered business name behind it. Products are not separate legal entities and do not carry their own registration.',
            [
                'eyebrow' => 'Structure',
                'band' => 'cloud',
            ]);

        $this->section($page, 8, 'organisation-checks', 'list', null, null,
            [
                'band' => 'section--cloud',
                'style' => 'checks',
                'full' => true,
                'items' => [
                    ['term' => 'Shared branding never creates shared systems: each product keeps its own data, its own security boundaries and its own releases.'],
                    ['term' => 'If one product has a problem, the others are unaffected.'],
                ],
            ]);

        $this->section($page, 9, 'identity', 'registration', 'Business identity', null,
            ['eyebrow' => 'Registration'],
            ContentState::PUBLISHED,
            'Renders only the public registration subset. The publication-state table and verification note stay internal (rules 8–11). The registration number is hidden by default.');

        $this->section($page, 10, 'contribution', 'prose', 'What we are aiming to contribute',
            'Practical technology that works in real conditions: connectivity for venues and communities, software that helps businesses run day to day, and an engineering culture that says plainly what is ready and what is not.',
            [
                'eyebrow' => 'Aim',
                'band' => 'cloud',
            ],
            ContentState::DRAFT,
            'D14: draft statement awaiting owner confirmation. Hidden from the public site until approved.');

        $this->section($page, 11, 'cta', 'cta', 'Want to work with CIVOLINK?',
            'Partnerships, projects and product questions all start in the same place.',
            [
                'actions' => [
                    ['href' => '/contact', 'label' => 'Contact CIVOLINK', 'variant' => 'primary'],
                    ['href' => '/technology', 'label' => 'How we build', 'variant' => 'ghost'],
                ],
            ]);
    }

    private function seedServices(Page $page): void
    {
        $this->section($page, 1, 'hero', 'hero', 'Services',
            'CIVOLINK provides wireless internet and ICT support, and builds business software and management platforms. This page separates what we provide from what we are building — so nothing here overstates what exists.',
            [
                'eyebrow' => 'What we do',
                'actions' => [
                    ['href' => '#what-we-provide', 'label' => 'What we provide', 'variant' => 'accent'],
                    ['href' => '#products', 'label' => 'Products', 'variant' => 'ghost'],
                ],
                'panel' => [
                    'heading' => 'At a glance',
                    'items' => [
                        ['strong' => 'Wireless internet & ICT support', 'badge' => 'Registered activity', 'badge_class' => 'dev', 'badge_light' => true],
                        ['strong' => 'CIVOLINK WIFI', 'badge' => 'In development', 'badge_class' => 'dev'],
                        ['strong' => 'Biashara Flow', 'badge' => 'In development', 'badge_class' => 'dev'],
                        ['strong' => 'Future products', 'badge' => 'Planned', 'badge_class' => 'planned'],
                    ],
                ],
            ]);

        $this->section($page, 2, 'what-we-provide', 'prose', 'What we provide',
            'The registered nature of business of CIVOLINK ENTERPRISES is Provision of Wireless Internet and ICT Support Services.',
            ['eyebrow' => 'Registered business activity']);

        $this->section($page, 3, 'provide-detail', 'cards', null, null,
            [
                'columns' => 2,
                'items' => [
                    [
                        'icon' => 'wifi',
                        'title' => 'Wireless internet and connectivity',
                        'body' => 'Managed Wi-Fi hotspot connectivity — the core of what the business is registered to provide. Visitor login, paid access and router provisioning for hotspot networks are engineered as an independent product: CIVOLINK WIFI (below).',
                    ],
                    [
                        'icon' => 'laptop',
                        'title' => 'ICT support services',
                        'body' => 'Practical ICT support for businesses and organisations. Support scope, channels and hours are being finalised and will be published on the contact page when confirmed.',
                    ],
                ],
            ]);

        $this->section($page, 4, 'what-we-are-building', 'cards', 'What we are building',
            'These are brand-positioning areas, not claims about registered activities or delivered services. Work appears here only when it exists.',
            [
                'eyebrow' => 'Brand positioning areas',
                'band' => 'cloud',
                'columns' => 4,
                'items' => [
                    ['flat' => true, 'title' => 'Business software', 'body' => 'Independently engineered software for business use.', 'badge' => 'In development', 'badge_class' => 'dev', 'badge_position' => 'after'],
                    ['flat' => true, 'title' => 'Business management systems', 'body' => 'Tools for running day-to-day business operations.', 'badge' => 'In development', 'badge_class' => 'dev', 'badge_position' => 'after'],
                    ['flat' => true, 'title' => 'Construction technology', 'body' => 'Technology support for construction businesses — a stated direction.', 'badge' => 'No product announced', 'badge_class' => 'planned', 'badge_position' => 'after'],
                    ['flat' => true, 'title' => 'Future digital products', 'body' => 'New products under consideration, approved individually.', 'badge' => 'Planned', 'badge_class' => 'planned', 'badge_position' => 'after'],
                ],
            ]);

        $this->section($page, 5, 'products', 'products', 'Products in the portfolio',
            'Each product is described with its honest stage. No pricing, coverage area, customer numbers or availability dates are published, because none are approved.',
            [
                'eyebrow' => 'Products',
                'variant' => 'details',
            ]);

        $this->section($page, 6, 'status', 'products', 'Product status summary', null,
            [
                'eyebrow' => 'Summary',
                'band' => 'cloud',
                'variant' => 'summary',
            ]);

        $this->section($page, 7, 'cta', 'cta', 'Not sure which fits?',
            'Tell us what you need — connectivity for a venue, software for a business, ICT support, or something else — and we will point you to the right place.',
            [
                'actions' => [
                    ['href' => '/contact', 'label' => 'Contact CIVOLINK', 'variant' => 'accent'],
                    ['href' => '/platforms', 'label' => 'See platforms', 'variant' => 'ghost'],
                ],
            ]);
    }

    private function seedPlatforms(Page $page): void
    {
        $this->section($page, 1, 'hero', 'hero', 'Our Platforms',
            'CIVOLINK is the umbrella over a set of independently engineered platforms. This page lists what exists, what each one is for, and what stage it is at. Nothing here is described as available when it is not.',
            [
                'eyebrow' => 'Platform directory',
                'theme' => 'light',
                'single' => true,
            ]);

        $this->section($page, 2, 'inventory', 'products', 'Platform inventory',
            'Every entry carries a stage label. Stage labels are evidence-based and re-verified before publication — a badge never claims more than the truth.',
            [
                'eyebrow' => 'Inventory',
                'variant' => 'inventory',
                'stage_key' => [
                    ['badge' => 'In preparation', 'badge_class' => 'prep', 'text' => 'content and planning under way; not built yet'],
                    ['badge' => 'In development', 'badge_class' => 'dev', 'text' => 'engineering work exists and is ongoing; not generally available'],
                    ['badge' => 'Planned', 'badge_class' => 'planned', 'text' => 'intended; no product announced'],
                    ['badge' => 'Future concept', 'badge_class' => 'future', 'text' => 'considered but not started; requires its own decision'],
                ],
            ]);

        $this->section($page, 3, 'independence', 'list', 'One front door, separate rooms',
            "Every platform under CIVOLINK keeps its own systems: its own data, its own security boundaries, its own releases and its own operational responsibilities.\n\nShared branding does not create shared logins, shared databases or shared privileged access. Failure of one platform does not take another with it. The corporate website itself holds no product data and connects to no product backend.",
            [
                'eyebrow' => 'Independence',
                'band' => 'section--navy',
                'style' => 'checks',
                'items' => [
                    ['term' => 'Own database and backend per product'],
                    ['term' => 'Own security boundaries and access control'],
                    ['term' => 'Own release cycle and operational responsibility'],
                    ['term' => 'No central account, no SSO, no shared sessions — today'],
                    ['term' => 'The corporate website publishes brand and product information only — no product backends'],
                ],
            ]);

        $this->section($page, 4, 'destinations', 'domains', 'Planned destinations',
            'Planned addresses are shown as text. They are not links until each one exists.',
            ['eyebrow' => 'Destinations']);

        $this->section($page, 5, 'future-products', 'list', 'Future products',
            'New products join the CIVOLINK brand only after individual approval. They inherit the identity — not the infrastructure. No future product is announced before it has been approved and can be described honestly.',
            [
                'eyebrow' => 'Growth',
                'band' => 'section--cloud',
                'style' => 'checks',
                'intro' => 'What joining the brand means:',
                'items' => [
                    ['term' => 'Use of the CIVOLINK identity, palette and approved logo variants'],
                    ['term' => 'Its own engineering, data and operations from day one'],
                    ['term' => 'Its own honest status label — no inherited “live” badge'],
                ],
            ]);

        $this->section($page, 6, 'cta', 'cta', 'Talk to us about a platform',
            'Questions about a platform, a partnership or an integration start here.',
            [
                'actions' => [
                    ['href' => '/services', 'label' => 'View services', 'variant' => 'accent'],
                    ['href' => '/contact', 'label' => 'Contact', 'variant' => 'ghost'],
                ],
            ]);
    }

    private function seedTechnology(Page $page): void
    {
        $this->section($page, 1, 'hero', 'hero', 'Technology',
            'How CIVOLINK systems are built and run. These are working engineering principles, not a published standard and not a product API.',
            [
                'eyebrow' => 'Engineering approach',
                'theme' => 'light',
                'panel' => [
                    'heading' => 'In one sentence',
                    'text' => 'Independent applications, shared presentation — one brand over systems that never borrow each other’s privileges.',
                    'light' => true,
                ],
            ]);

        $this->section($page, 2, 'principles', 'list', 'How CIVOLINK is built', null,
            [
                'eyebrow' => 'Principles',
                'style' => 'principles',
                'items' => [
                    [
                        'term' => 'Build against a product, not a monolith',
                        'detail' => 'Each product is its own application with its own data and its own release cycle. There is no shared core that everything depends on. A change in one product cannot break another by accident.',
                    ],
                    [
                        'term' => 'Independent applications, shared presentation',
                        'detail' => 'Products present themselves under one brand identity while remaining separate systems. The corporate website publishes brand and product information only — it holds no product data, connects to no product backend, and offers no shared login.',
                    ],
                    [
                        'term' => 'Small, explicit, versioned — when they exist',
                        'detail' => 'Where interfaces exist, they are small, explicit and versioned. Public API documentation does not exist yet. When it does, it will live at the planned documentation portal — docs.civolink.co.ke (future) — which is not linked because it does not exist.',
                    ],
                    [
                        'term' => 'Boundaries before features',
                        'detail' => 'Security boundaries, data ownership and operational responsibility are defined before features are added. Failure of one system does not take another with it. Access is granted per system, never inherited from the brand.',
                    ],
                    [
                        'term' => 'A pattern, not a specification',
                        'detail' => 'These principles are observed across current engineering work. They are not a contractual specification, a service-level agreement or a guarantee of uptime. Product-specific documentation will be published per product when each product is ready for it.',
                    ],
                    [
                        'term' => 'Status honesty in every interface',
                        'detail' => 'Anything built under this brand shows its true state: planned, in development, or live. Badges are re-verified before release. A badge reading “Live” on something that is not live is a defect, not a style choice.',
                    ],
                ],
            ]);

        $this->section($page, 3, 'sitebuild', 'list', 'How this site is built',
            'The corporate website is a Laravel application: server-rendered pages from Blade templates with a small SQLite content store behind an authenticated administration area. It uses no third-party assets, no analytics and no advertising. Nginx and PHP-FPM serve it in production.',
            [
                'eyebrow' => 'This website',
                'band' => 'section--cloud',
                'style' => 'checks',
                'items' => [
                    ['term' => 'Semantic HTML5, one shared stylesheet, minimal JavaScript'],
                    ['term' => 'System font stack — no web-font downloads, no font CDNs'],
                    ['term' => 'Six approved brand colours only; no third-party images'],
                    ['term' => 'No analytics, no trackers, no third-party requests; only the session cookie needed to operate'],
                    ['term' => 'Contact form: not connected to delivery until privacy terms are approved'],
                ],
            ],
            ContentState::PUBLISHED,
            'D22 is now implemented: this section describes the shipped stack (Laravel + SQLite + admin area) instead of the earlier static-HTML proposal.');

        $this->section($page, 4, 'docs', 'prose', 'Where technical writing will live',
            'A documentation and support portal is planned at docs.civolink.co.ke. It does not exist yet and is not linked. Until it does, technical questions go through the contact page.',
            [
                'eyebrow' => 'Documentation',
                'split_note' => [
                    'lead' => 'No public API is claimed.',
                    'text' => 'Illustrative payload examples, sample endpoints and integration sandboxes are deliberately absent from this page — they would imply interfaces that do not exist. They belong with the future documentation portal, when there is something real to document.',
                ],
            ]);

        $this->section($page, 5, 'cta', 'cta', 'Planning an integration?',
            'If you are evaluating an integration or a technical partnership, tell us what you are building and which platform you want to work with.',
            [
                'actions' => [
                    ['href' => '/contact', 'label' => 'Contact CIVOLINK', 'variant' => 'accent'],
                    ['href' => '/platforms', 'label' => 'See platforms', 'variant' => 'ghost'],
                ],
            ]);
    }

    private function seedContact(Page $page): void
    {
        $this->section($page, 1, 'hero', 'hero', 'Contact',
            'Choose the route that matches your message. Contact channels are being confirmed; approved channels are published here as soon as they exist.',
            [
                'eyebrow' => 'Enquiries',
                'theme' => 'light',
                'single' => true,
            ]);

        $this->section($page, 2, 'routes', 'cards', 'Where your message should go', null,
            [
                'eyebrow' => 'Routing',
                'columns' => 3,
                'items' => [
                    ['flat' => true, 'title' => 'General enquiries', 'body' => 'Questions about CIVOLINK, the brand, partnerships in principle.', 'meta_label' => 'Channel', 'meta' => 'info@civolink.co.ke'],
                    ['flat' => true, 'title' => 'Partnerships', 'body' => 'Working together, venue or reseller conversations, integrations.', 'meta_label' => 'Channel', 'meta' => 'info@civolink.co.ke'],
                    ['flat' => true, 'title' => 'Technical', 'body' => 'Questions about a product or an integration.', 'meta_label' => 'Channel', 'meta' => 'info@civolink.co.ke'],
                ],
            ]);

        $this->section($page, 3, 'channels', 'contact_channels', 'Contact channels and addresses',
            'Approved channels are published here as soon as they are confirmed. Phone numbers, WhatsApp, social accounts and support hours are not yet published, because they have not been confirmed — nothing here is guessed. Registered and postal addresses are registration information and are not published as places to visit.',
            [
                'eyebrow' => 'Details',
                'cloud' => true,
                'note_title' => 'Addresses — not published',
                'note_body' => 'CIVOLINK ENTERPRISES has registered business particulars in Nairobi. A registered address is registration information — it is not published here as a staffed office or a place to walk in, because that has not been confirmed.',
            ]);

        $this->section($page, 4, 'send-message', 'contact_form', 'Send a message', null,
            [
                'eyebrow' => 'Message',
                'notice' => 'Prototype form — does not send anything. You can type and validate locally; with JavaScript enabled nothing leaves your browser; without it, messages are discarded by the server. No data is delivered, stored or logged.',
                'privacy_line' => 'Privacy: this prototype collects nothing. A production form would link its privacy notice here — the privacy policy must exist before any real submission is possible.',
                'aside_title' => 'Technical support',
                'aside_body' => 'info@civolink.co.ke — for technical questions. Do not use this page for urgent service issues until support routing is published. Existing product customers will be told directly where support runs from.',
            ]);

        $this->section($page, 5, 'alternatives', 'prose', 'Not sure which route fits?',
            'Read what we provide first, or look at the platform inventory — most questions start there.',
            [
                'eyebrow' => 'Before you write',
                'band' => 'cloud',
                'button_href' => '/services',
                'button_label' => 'View services',
                'button2_href' => '/platforms',
                'button2_label' => 'See platforms',
            ]);
    }

    private function seedLegal(string $slug): void
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        if ($slug === 'privacy-policy') {
            $this->section($page, 1, 'hero', 'hero', 'Privacy Policy',
                'This privacy policy is a draft awaiting owner approval. It is not in force.',
                ['eyebrow' => 'Legal · Draft', 'theme' => 'light', 'single' => true]);

            $this->section($page, 2, 'legal-notice', 'notice', 'Draft — for owner approval only.',
                'Publication requires owner authorization. Until approved and published, this page makes no commitments.',
                ['tone' => 'draft'],
                ContentState::PUBLISHED,
                'Standing draft banner (G-01). The body below stays draft until approval.');

            $this->section($page, 3, 'legal-intro', 'prose', 'Introduction',
                'CIVOLINK respects the privacy of all visitors to our corporate website. This draft outlines our data practices and will be published following owner approval.',
                [], ContentState::DRAFT,
                'G-01: draft awaiting owner approval before publication.');

            $this->section($page, 4, 'legal-collect', 'prose', 'Information we collect',
                'The corporate website does not run analytics, advertising or trackers, and makes no third-party requests: styles, scripts and images are all served from this site. Only the session cookie needed to operate the site is set. The contact form does not deliver messages.',
                [], ContentState::DRAFT,
                'G-01: detailed provisions to be verified and approved before publication. Wording rewritten to match actual behaviour (legacy claim of "no network requests" removed).');

            $this->section($page, 5, 'legal-contact', 'prose', 'Contact',
                'General privacy enquiries: info@civolink.co.ke.',
                [], ContentState::DRAFT,
                'G-01: contact particulars to be verified and approved before publication.');

            return;
        }

        $this->section($page, 1, 'hero', 'hero', 'Terms of Use',
            'These terms of use are a draft awaiting owner approval. They are not in force.',
            ['eyebrow' => 'Legal · Draft', 'theme' => 'light', 'single' => true]);

        $this->section($page, 2, 'legal-notice', 'notice', 'Draft — for owner approval only.',
            'Publication requires owner authorization. Until approved and published, this page makes no commitments.',
            ['tone' => 'draft'],
            ContentState::PUBLISHED,
            'Standing draft banner (G-01). The body below stays draft until approval.');

        $this->section($page, 3, 'legal-acceptance', 'prose', 'Acceptance',
            'These terms govern your use of the CIVOLINK corporate website. This draft will be published following owner authorization.',
            [], ContentState::DRAFT,
            'G-01: draft awaiting owner approval before publication.');

        $this->section($page, 4, 'legal-usage', 'prose', 'Usage rules',
            'Provisions to be verified and approved before publication.',
            [], ContentState::DRAFT,
            'G-01: placeholder provisions — replace with the approved terms before publishing.');

        $this->section($page, 5, 'legal-liability', 'prose', 'Limitation of liability',
            'Provisions to be verified and approved before publication.',
            [], ContentState::DRAFT,
            'G-01: placeholder provisions — replace with the approved terms before publishing.');
    }

    /* ------------------------------------------------------------------ */
    /* Media                                                               */
    /* ------------------------------------------------------------------ */

    private function seedMedia(): void
    {
        $assets = [
            ['path' => 'assets/logos/CIVOLINK_Primary.png', 'alt' => 'CIVOLINK', 'caption' => 'Primary logo'],
            ['path' => 'assets/logos/CIVOLINK_Mark.png', 'alt' => 'CIVOLINK mark', 'caption' => 'Brand mark'],
        ];

        foreach ($assets as $asset) {
            $absolute = public_path($asset['path']);
            if (! is_file($absolute)) {
                continue;
            }

            Media::query()->firstOrCreate(
                ['path' => $asset['path']],
                [
                    'original_name' => basename($asset['path']),
                    'mime_type' => 'image/png',
                    'size' => (int) filesize($absolute),
                    'alt' => $asset['alt'],
                    'caption' => $asset['caption'],
                    'is_upload' => false,
                    'uploaded_by' => $this->admin->id,
                ]
            );
        }
    }
}
