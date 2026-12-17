<?php

namespace Tests\Feature;

use App\Models\ContentRecord;
use App\Models\Domain;
use App\Models\Product;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Administration area, content workflow and governance behaviour.
 *
 * Credentials come from the seeded users:
 *  - administrator: admin@civolink.co.ke
 *  - editor:        editor@civolink.co.ke
 * both with the local seed password (see docs/website reports).
 */
class AdminCmsTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_EMAIL = 'admin@civolink.co.ke';
    private const EDITOR_EMAIL = 'editor@civolink.co.ke';
    private const SEED_PASSWORD = 'ChangeMe-Local-2026!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginAs(string $email): void
    {
        $this->post('/admin/login', [
            'email' => $email,
            'password' => self::SEED_PASSWORD,
        ])->assertRedirect('/admin');
    }

    /* ---------------------------------------------------------- guards */

    public function test_guest_is_redirected_from_admin_area_to_login(): void
    {
        foreach (['/admin', '/admin/content', '/admin/products', '/admin/preview/about'] as $uri) {
            $this->get($uri)->assertRedirect(route('admin.login'));
        }
    }

    public function test_wrong_password_does_not_authenticate(): void
    {
        // Establish the login page as the previous URL first (as a browser would).
        $this->get('/admin/login')->assertOk();

        $this->post('/admin/login', [
            'email' => self::ADMIN_EMAIL,
            'password' => 'not-the-password',
        ])->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => self::ADMIN_EMAIL,
                'password' => 'wrong-'.$i,
            ]);
        }

        $this->post('/admin/login', [
            'email' => self::ADMIN_EMAIL,
            'password' => self::SEED_PASSWORD,
        ])->assertStatus(429);
    }

    public function test_administrator_can_login_and_reach_dashboard(): void
    {
        $this->loginAs(self::ADMIN_EMAIL);

        $this->assertAuthenticated();
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_editor_can_login(): void
    {
        $this->loginAs(self::EDITOR_EMAIL);

        $this->assertAuthenticated();
        $this->get('/admin')->assertOk();
        $this->assertTrue(auth()->user()->role === User::ROLE_EDITOR);
    }

    public function test_logout_invalidates_the_session(): void
    {
        $this->loginAs(self::ADMIN_EMAIL);

        $this->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_seeded_administrator_password_is_hashed(): void
    {
        $user = User::where('email', self::ADMIN_EMAIL)->firstOrFail();

        $this->assertTrue(password_verify(self::SEED_PASSWORD, $user->password));
        $this->assertTrue($user->isAdmin());
    }

    /* ------------------------------------------------ authorization */

    public function test_editor_cannot_delete_products(): void
    {
        $this->loginAs(self::EDITOR_EMAIL);
        $product = Product::firstOrFail();

        $this->delete('/admin/products/'.$product->id)->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_editor_cannot_delete_sections(): void
    {
        $this->loginAs(self::EDITOR_EMAIL);
        $section = Section::firstOrFail();

        $this->delete('/admin/sections/'.$section->id)->assertForbidden();
        $this->assertDatabaseHas('sections', ['id' => $section->id]);
    }

    public function test_editor_can_update_content_records(): void
    {
        $this->loginAs(self::EDITOR_EMAIL);
        $record = ContentRecord::where('key', 'privacy_note')->firstOrFail();

        $this->put('/admin/content/'.$record->id, [
            'label' => $record->label,
            'value' => 'Editor update marker',
            'visibility' => 'public',
            'sort' => $record->sort,
            'internal_note' => $record->internal_note,
        ])->assertRedirect();

        $this->assertDatabaseHas('content_records', [
            'id' => $record->id,
            'value' => 'Editor update marker',
        ]);
    }

    /* ------------------------------------------------- record governance */

    public function test_record_visibility_controls_public_rendering(): void
    {
        $this->loginAs(self::ADMIN_EMAIL);
        $record = ContentRecord::where('key', 'privacy_note')->firstOrFail();
        $original = (string) $record->value;

        $this->put('/admin/content/'.$record->id, [
            'label' => $record->label,
            'value' => $original.' VISIBILITY-MARKER',
            'visibility' => 'public',
            'sort' => $record->sort,
        ]);
        $this->get('/')->assertSee('VISIBILITY-MARKER', false);

        $this->put('/admin/content/'.$record->id, [
            'label' => $record->label,
            'value' => $original.' VISIBILITY-MARKER',
            'visibility' => 'internal',
            'sort' => $record->sort,
        ]);
        $this->get('/')->assertDontSee('VISIBILITY-MARKER', false);

        // restore
        $this->put('/admin/content/'.$record->id, [
            'label' => $record->label,
            'value' => $original,
            'visibility' => 'public',
            'sort' => $record->sort,
        ]);
        $this->get('/')->assertSee($original, false);
    }

    public function test_internal_records_never_render_on_public_or_preview_pages(): void
    {
        $registration = ContentRecord::where('key', 'registration_number')->firstOrFail();
        $this->assertSame('internal', $registration->visibility);
        $this->assertSame('published', $registration->status);

        $this->loginAs(self::ADMIN_EMAIL);

        foreach (['/', '/about', '/services', '/platforms', '/contact'] as $uri) {
            $this->get($uri)->assertDontSee($registration->value, false);
        }

        // Preview relaxes publication status but never visibility.
        $this->get('/admin/preview/about')->assertDontSee($registration->value, false);
    }

    public function test_changes_are_recorded_in_history(): void
    {
        $this->loginAs(self::ADMIN_EMAIL);
        $record = ContentRecord::where('key', 'privacy_note')->firstOrFail();

        $this->put('/admin/content/'.$record->id, [
            'label' => $record->label,
            'value' => (string) $record->value.' [history-marker]',
            'visibility' => 'public',
            'sort' => $record->sort,
        ])->assertRedirect();

        $this->get('/admin/history')
            ->assertOk()
            ->assertSee('footer.privacy_note', false);
    }

    /* --------------------------------------------------- workflow */

    public function test_draft_section_is_hidden_from_public_but_shown_in_preview(): void
    {
        $mission = Section::where('key', 'mission')->where('status', 'draft')->firstOrFail();

        $this->get('/about')->assertDontSee('practical, independently engineered digital solutions', false);

        $this->loginAs(self::ADMIN_EMAIL);
        $this->get('/admin/preview/about')
            ->assertOk()
            ->assertSee('practical, independently engineered digital solutions', false);
    }

    public function test_editor_can_move_draft_to_review(): void
    {
        $this->loginAs(self::EDITOR_EMAIL);
        $mission = Section::where('key', 'mission')->firstOrFail();
        $this->assertSame('draft', $mission->status);

        $this->post('/admin/status', [
            'type' => 'section',
            'id' => $mission->id,
            'to' => 'review',
        ])->assertRedirect();

        $this->assertDatabaseHas('sections', ['id' => $mission->id, 'status' => 'review']);
    }

    public function test_editor_cannot_approve_or_publish(): void
    {
        $this->loginAs(self::EDITOR_EMAIL);
        $mission = Section::where('key', 'mission')->firstOrFail();

        // draft -> review is allowed for editors
        $this->post('/admin/status', ['type' => 'section', 'id' => $mission->id, 'to' => 'review'])
            ->assertRedirect();

        // review -> approved is administrator-only
        $this->post('/admin/status', ['type' => 'section', 'id' => $mission->id, 'to' => 'approved']);
        $this->assertDatabaseHas('sections', ['id' => $mission->id, 'status' => 'review']);

        $this->get('/admin/sections/'.$mission->id.'/edit')->assertOk();
    }

    public function test_administrator_approves_and_publishes_a_section(): void
    {
        $this->loginAs(self::ADMIN_EMAIL);
        $mission = Section::where('key', 'mission')->firstOrFail();

        $this->post('/admin/status', ['type' => 'section', 'id' => $mission->id, 'to' => 'review'])
            ->assertRedirect();
        $this->post('/admin/status', ['type' => 'section', 'id' => $mission->id, 'to' => 'approved'])
            ->assertRedirect();
        $this->post('/admin/status', ['type' => 'section', 'id' => $mission->id, 'to' => 'published'])
            ->assertRedirect();

        $this->assertDatabaseHas('sections', ['id' => $mission->id, 'status' => 'published']);
        $this->get('/about')->assertSee('practical, independently engineered digital solutions', false);

        // unpublish: published -> approved removes it from the public site
        $this->post('/admin/status', ['type' => 'section', 'id' => $mission->id, 'to' => 'approved'])
            ->assertRedirect();
        $this->get('/about')->assertDontSee('practical, independently engineered digital solutions', false);
    }

    public function test_illegal_transition_is_rejected(): void
    {
        $this->loginAs(self::ADMIN_EMAIL);
        $mission = Section::where('key', 'mission')->firstOrFail();

        // draft -> published is not a legal step
        $this->post('/admin/status', ['type' => 'section', 'id' => $mission->id, 'to' => 'published']);
        $this->assertDatabaseHas('sections', ['id' => $mission->id, 'status' => 'draft']);
    }

    /* -------------------------------------------- products and domains */

    public function test_product_availability_and_detail_round_trip(): void
    {
        $this->loginAs(self::ADMIN_EMAIL);
        $product = Product::where('slug', 'civoli-wifi')->firstOrFail();

        $this->put('/admin/products/'.$product->id, [
            'name' => $product->name,
            'slug' => $product->slug,
            'anchor' => $product->anchor,
            'stage' => 'in_development',
            'summary' => $product->summary,
            'description' => $product->description,
            'availability' => 'Not generally available - updated marker',
            'detail' => [
                'intro' => 'Detail intro marker',
                'checklist' => ['Line one', 'Line two'],
                'button_href' => '/contact',
                'button_label' => 'Ask us',
            ],
            'visibility' => 'public',
            'internal_note' => $product->internal_note,
            'sort' => $product->sort,
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('Not generally available - updated marker', $product->availability);
        $this->assertSame('Detail intro marker', $product->detail['intro']);
        $this->assertSame(['Line one', 'Line two'], $product->detail['checklist']);

        $this->get('/services')
            ->assertSee('Not generally available - updated marker', false)
            ->assertSee('Detail intro marker', false);
    }

    public function test_governed_domain_states_render_correct_labels(): void
    {
        $operational = Domain::where('state', 'operational')->firstOrFail();
        $planned = Domain::where('state', 'planned')->firstOrFail();
        $future = Domain::where('state', 'future_concept')->firstOrFail();

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee($operational->domain, false);
        $home->assertSee($planned->domain, false);
        $home->assertSee($future->domain, false);

        // operational shows as live; future concept is spelled out
        $home->assertSee('>live<', false);
        $home->assertSee('future concept', false);

        // no invented labels for planned domains beyond their state name
        $home->assertSee('>planned<', false);
    }

    public function test_contact_form_posts_to_local_endpoint_only(): void
    {
        $response = $this->get('/contact');
        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertStringContainsString('method="post"', $html);
        $this->assertStringContainsString('action="/contact"', $html);
        // No external or mailto form target; mailto: links in the contact
        // channel list are legitimate and unrelated to the form action.
        $this->assertStringNotContainsString('action="mailto:', $html);
        $this->assertStringNotContainsString('action="http', $html);
        $this->assertStringNotContainsString('action="https', $html);
    }
}
