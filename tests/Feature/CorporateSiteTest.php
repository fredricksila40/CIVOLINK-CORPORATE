<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorporateSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Clean canonical routes that must return HTTP 200.
     *
     * @return array<string, array{0: string}>
     */
    public static function canonicalRoutes(): array
    {
        return [
            'home' => ['/'],
            'services' => ['/services'],
            'platforms' => ['/platforms'],
            'solutions alias' => ['/solutions'],
            'technology' => ['/technology'],
            'about' => ['/about'],
            'contact' => ['/contact'],
            'privacy-policy draft' => ['/privacy-policy'],
            'terms draft' => ['/terms'],
        ];
    }

    /**
     * Legacy *.html URLs that must 301 in a single hop to the clean route.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function legacyRedirects(): array
    {
        return [
            'index.html' => ['/index.html', '/'],
            'services.html' => ['/services.html', '/services'],
            'platforms.html' => ['/platforms.html', '/platforms'],
            'about.html' => ['/about.html', '/about'],
            'contact.html' => ['/contact.html', '/contact'],
            'our-platforms.html' => ['/our-platforms.html', '/platforms'],
            'technology.html' => ['/technology.html', '/technology'],
        ];
    }

    /**
     * @dataProvider canonicalRoutes
     */
    public function test_canonical_routes_return_200(string $uri): void
    {
        $response = $this->get($uri);

        $response->assertStatus(200);
        $response->assertOk();
    }

    /**
     * @dataProvider legacyRedirects
     */
    public function test_legacy_html_urls_redirect_single_hop_301(string $legacy, string $canonical): void
    {
        $response = $this->get($legacy);

        $response->assertStatus(301);
        $response->assertRedirect(url($canonical));

        // Exact Location header (absolute URL to the clean route)
        $this->assertSame(
            url($canonical),
            $response->headers->get('Location'),
            "Location header for {$legacy} must be exactly {$canonical}"
        );
    }

    public function test_legacy_redirects_are_single_hop_not_chains(): void
    {
        foreach (self::legacyRedirects() as $legacy => [$from, $to]) {
            $first = $this->get($from);
            $this->assertSame(301, $first->getStatusCode(), "{$from} must be 301");

            $location = $first->headers->get('Location');
            $this->assertNotNull($location, "{$from} must send Location");

            // Following the Location must not yield another redirect to a third URL
            $path = parse_url($location, PHP_URL_PATH) ?: '/';
            $second = $this->get($path);
            $this->assertSame(
                200,
                $second->getStatusCode(),
                "Hop from {$from} -> {$path} must land on 200 (no redirect chain)"
            );
        }
    }

    public function test_sitemap_xml_is_valid_and_uses_canonical_clean_urls(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = $response->getContent();
        $this->assertNotFalse($xml);

        $document = simplexml_load_string($xml);
        $this->assertNotFalse($document, 'sitemap.xml must be well-formed XML');

        $locations = [];
        foreach ($document->url as $url) {
            $locations[] = (string) $url->loc;
        }

        $this->assertNotEmpty($locations, 'sitemap must list at least one URL');

        foreach ($locations as $loc) {
            $this->assertStringStartsWith('https://civolink.co.ke/', $loc, "sitemap URL must use canonical host: {$loc}");
            $this->assertStringNotContainsString('.html', $loc, "sitemap must not list legacy .html URLs: {$loc}");
        }

        $this->assertContains('https://civolink.co.ke/', $locations);
        $this->assertContains('https://civolink.co.ke/about', $locations);
        $this->assertContains('https://civolink.co.ke/services', $locations);
        $this->assertContains('https://civolink.co.ke/platforms', $locations);
        $this->assertContains('https://civolink.co.ke/technology', $locations);
        $this->assertContains('https://civolink.co.ke/contact', $locations);
    }

    public function test_robots_txt_is_valid_and_references_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $body = $response->getContent();
        $this->assertNotFalse($body);
        $this->assertStringContainsString('User-agent:', $body);
        $this->assertStringContainsString('Allow: /', $body);
        $this->assertStringContainsString('Sitemap: https://civolink.co.ke/sitemap.xml', $body);
    }

    public function test_security_headers_present_on_responses(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Strict-Transport-Security');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-src 'none'", $csp);

        $hsts = $response->headers->get('Strict-Transport-Security');
        $this->assertStringContainsString('max-age=31536000', $hsts);
    }

    public function test_contact_get_renders_inert_form_with_clear_status(): void
    {
        $response = $this->get('/contact');

        $response->assertStatus(200);
        $response->assertSee('Contact');
        $response->assertSee('info@civolink.co.ke');

        $html = $response->getContent();

        // Inert: no form action that would dispatch externally
        $this->assertStringNotContainsString('action="mailto:', $html, 'Contact page must not use mailto form action');
        $this->assertStringContainsString('method="post"', $html, 'Form must POST (prevents form data leaking via GET URLs/logs)');
        $this->assertStringContainsString('action="/contact"', $html, 'Form must post to the same-origin /contact endpoint only');
        $this->assertStringNotContainsString('action="http', $html, 'Contact form must not post to an external URL');
        $this->assertStringNotContainsString('action="https', $html, 'Contact form must not post to an external URL');

        // Prototype form is client-side only (data-prototype-form, no action)
        $this->assertStringContainsString('data-prototype-form', $html, 'Expected inert prototype form marker');
        $this->assertStringContainsString('does not send anything', $html, 'Expected clear inert status copy');
    }

    public function test_contact_post_is_inert_no_mail_dispatch_returns_interim_status(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $response = $this->post('/contact', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'message' => 'Hello',
        ]);

        $response->assertStatus(200);
        $response->assertSee('pending approval', false);
        $response->assertSee('info@civolink.co.ke', false);

        \Illuminate\Support\Facades\Mail::assertNothingSent();
    }

    public function test_pages_have_title_and_canonical_link(): void
    {
        foreach (['/', '/about', '/services', '/platforms', '/contact'] as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200);
            $response->assertSee('<title>', false);
            $response->assertSee('rel="canonical"', false);
            $response->assertSee('og:title', false);
        }
    }

    public function test_home_page_links_resolve_to_canonical_routes(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        foreach (['/about', '/services', '/platforms', '/contact'] as $href) {
            $response->assertSee($href, false);
        }
    }

    public function test_solutions_alias_serves_platforms_content(): void
    {
        $alias = $this->get('/solutions');
        $canonical = $this->get('/platforms');

        $alias->assertStatus(200);
        $canonical->assertStatus(200);
        $this->assertSame(
            $canonical->getContent(),
            $alias->getContent(),
            '/solutions must render the same page as the canonical /platforms route'
        );
    }

    public function test_static_assets_referenced_by_layout_exist(): void
    {
        $assets = [
            public_path('assets/css/styles.css'),
            public_path('assets/css/content.css'),
            public_path('assets/css/admin.css'),
            public_path('assets/js/main.js'),
            public_path('assets/js/admin.js'),
            public_path('assets/logos/CIVOLINK_Primary.png'),
            public_path('assets/logos/CIVOLINK_Mark.png'),
        ];

        foreach ($assets as $path) {
            $this->assertFileExists($path, 'Missing public asset: '.$path);
        }

        $home = $this->get('/');
        $home->assertSee('assets/css/styles.css', false);
        $home->assertSee('assets/css/content.css', false);
        $home->assertSee('assets/js/main.js', false);
    }
}
