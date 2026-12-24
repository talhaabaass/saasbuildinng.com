<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\NotFoundLog;
use App\Models\Package;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use App\Services\SeoScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function actAs(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true] + $attrs);
        Sanctum::actingAs($user);

        return $user;
    }

    private function postData(array $over = []): array
    {
        return $over + ['title' => 'Hello world', 'content' => '<p>Body</p>', 'status' => 'draft'];
    }

    // ---- roles & login ---------------------------------------------------------------

    public function test_staff_can_sign_in_but_plain_users_and_disabled_accounts_cannot(): void
    {
        User::factory()->create(['email' => 'a@x.test', 'role' => 'author', 'password' => 'secret-pass']);
        User::factory()->create(['email' => 'u@x.test', 'role' => 'user', 'password' => 'secret-pass']);
        User::factory()->create(['email' => 'd@x.test', 'role' => 'editor', 'password' => 'secret-pass', 'is_active' => false]);

        $this->postJson('/api/admin/login', ['email' => 'a@x.test', 'password' => 'secret-pass'])
            ->assertOk()->assertJsonPath('user.role', 'author')->assertJsonPath('user.permissions', ['posts.own']);
        $this->postJson('/api/admin/login', ['email' => 'u@x.test', 'password' => 'secret-pass'])->assertStatus(422);
        $this->postJson('/api/admin/login', ['email' => 'd@x.test', 'password' => 'secret-pass'])->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_author_is_limited_to_their_own_unpublished_posts(): void
    {
        $author = $this->actAs('author');
        $other = User::factory()->create(['role' => 'author']);
        $theirs = Post::create($this->postData(['slug' => 'theirs', 'author_id' => $other->id]));

        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/admin/settings')->assertForbidden();
        $this->getJson('/api/admin/services')->assertForbidden();
        $this->getJson('/api/admin/inquiries')->assertForbidden();
        $this->getJson('/api/admin/seo/site')->assertForbidden();

        // cannot publish: asking for "published" saves a draft
        $res = $this->postJson('/api/admin/posts', $this->postData(['status' => 'published']))->assertCreated();
        $res->assertJsonPath('data.status', 'draft')->assertJsonPath('data.author_id', $author->id);

        // sees only their own posts, cannot open or edit other people's
        $this->getJson('/api/admin/posts')->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/posts/'.$theirs->id)->assertForbidden();
        $this->putJson('/api/admin/posts/'.$theirs->id, $this->postData())->assertForbidden();
        $this->deleteJson('/api/admin/posts/'.$theirs->id)->assertForbidden();

        // can submit for review, but not edit once it is live
        $id = $res->json('data.id');
        $this->putJson("/api/admin/posts/$id", $this->postData(['status' => 'pending']))->assertOk()->assertJsonPath('data.status', 'pending');
        Post::find($id)->update(['status' => 'published']);
        $this->putJson("/api/admin/posts/$id", $this->postData())->assertForbidden();
        $this->deleteJson("/api/admin/posts/$id")->assertForbidden();
    }

    public function test_editor_publishes_but_cannot_manage_users_or_settings(): void
    {
        $this->actAs('editor');

        $this->postJson('/api/admin/posts', $this->postData(['status' => 'published']))->assertCreated()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/admin/services')->assertOk();
        $this->getJson('/api/admin/seo/site')->assertOk();
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/admin/settings')->assertForbidden();
        $this->getJson('/api/admin/redirects')->assertForbidden();
    }

    public function test_seo_manager_gets_only_seo_settings_and_cannot_publish(): void
    {
        $this->actAs('seo_manager');

        $groups = collect($this->getJson('/api/admin/settings')->assertOk()->json('data'))->pluck('key')->all();
        $this->assertEqualsCanonicalizing(['seo', 'seo_tech', 'tracking'], $groups);

        // brand settings are silently ignored for this role
        $this->putJson('/api/admin/settings', ['values' => ['site_name' => 'Hacked', 'og_locale' => 'en_GB']])->assertOk();
        $this->assertSame('en_GB', Setting::get('og_locale'));
        $this->assertNotSame('Hacked', Setting::get('site_name'));

        $this->postJson('/api/admin/posts', $this->postData(['status' => 'published']))->assertCreated()->assertJsonPath('data.status', 'draft');
        $this->getJson('/api/admin/redirects')->assertOk();
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_support_only_sees_inquiries(): void
    {
        $this->actAs('support');
        $this->getJson('/api/admin/inquiries')->assertOk();
        $this->getJson('/api/admin/posts')->assertForbidden();
        $this->getJson('/api/admin/dashboard')->assertOk()->assertJsonMissingPath('site_score');
    }

    // ---- user management -------------------------------------------------------------

    public function test_admin_can_add_unlimited_users_with_roles(): void
    {
        $this->actAs('admin');

        foreach (['admin', 'editor', 'author', 'author', 'seo_manager'] as $i => $role) {
            $this->postJson('/api/admin/users', ['name' => "User $i", 'email' => "u$i@x.test", 'role' => $role, 'password' => 'password123'])->assertCreated();
        }
        $this->assertSame(2, User::where('role', 'admin')->count());
        $this->getJson('/api/admin/users')->assertOk()->assertJsonPath('total', 6);
        $this->getJson('/api/admin/users/roles')->assertOk()->assertJsonCount(5, 'data');

        $this->postJson('/api/admin/users', ['name' => 'Bad', 'email' => 'bad@x.test', 'role' => 'superuser', 'password' => 'password123'])->assertStatus(422);
        $this->postJson('/api/admin/users', ['name' => 'Dup', 'email' => 'u0@x.test', 'role' => 'author', 'password' => 'password123'])->assertStatus(422);
        $this->postJson('/api/admin/users', ['name' => 'Short', 'email' => 's@x.test', 'role' => 'author', 'password' => '123'])->assertStatus(422);
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $me = $this->actAs('admin');

        $this->putJson('/api/admin/users/'.$me->id, ['name' => 'Me', 'email' => $me->email, 'role' => 'author', 'is_active' => true])->assertStatus(422);
        $this->putJson('/api/admin/users/'.$me->id, ['name' => 'Me', 'email' => $me->email, 'role' => 'admin', 'is_active' => false])->assertStatus(422);
        $this->deleteJson('/api/admin/users/'.$me->id)->assertStatus(422);
        $this->putJson('/api/admin/users/'.$me->id, ['name' => 'Renamed', 'email' => $me->email, 'role' => 'admin', 'is_active' => true])->assertOk();
    }

    public function test_disabling_or_deleting_a_user_revokes_tokens_and_keeps_their_posts(): void
    {
        $admin = $this->actAs('admin');
        $author = User::factory()->create(['role' => 'author']);
        $author->createToken('t');
        $post = Post::create($this->postData(['slug' => 'kept', 'author_id' => $author->id]));

        $this->putJson('/api/admin/users/'.$author->id, ['name' => 'A', 'email' => $author->email, 'role' => 'author', 'is_active' => false])->assertOk();
        $this->assertSame(0, $author->tokens()->count());

        $this->deleteJson('/api/admin/users/'.$author->id)->assertNoContent();
        $this->assertNull(User::find($author->id));
        $this->assertSame($admin->id, $post->fresh()->author_id);
    }

    // ---- redirects & 404 monitor ------------------------------------------------------

    public function test_legacy_insights_urls_redirect_to_blogs(): void
    {
        $this->get('/insights')->assertRedirect('/blogs')->assertStatus(301);
        $this->get('/insights/seo-guide')->assertRedirect('/blogs/seo-guide')->assertStatus(301);
    }

    public function test_changing_a_live_post_slug_creates_a_301_redirect(): void
    {
        $this->actAs('editor');
        $id = $this->postJson('/api/admin/posts', $this->postData(['title' => 'Old title', 'status' => 'published']))->json('data.id');
        $this->get('/blogs/old-title')->assertOk();

        $this->putJson("/api/admin/posts/$id", $this->postData(['title' => 'Old title', 'slug' => 'new-title', 'status' => 'published']))->assertOk();

        $this->get('/blogs/old-title')->assertRedirect('/blogs/new-title')->assertStatus(301);
        $this->get('/blogs/new-title')->assertOk();
        $this->assertSame(1, Redirect::first()->hits);
    }

    public function test_missing_urls_are_logged_and_a_redirect_clears_them(): void
    {
        $this->get('/no-such-page')->assertNotFound();
        $this->get('/no-such-page')->assertNotFound();
        $this->get('/missing.png')->assertNotFound();
        $this->assertSame(2, NotFoundLog::where('path', '/no-such-page')->value('hits'));
        $this->assertSame(0, NotFoundLog::where('path', '/missing.png')->count());

        $this->actAs('seo_manager');
        $this->postJson('/api/admin/redirects', ['from_path' => '/no-such-page/', 'to_url' => '/services', 'status_code' => 301])->assertCreated();
        $this->assertSame(0, NotFoundLog::count());
        $this->get('/no-such-page?utm=1')->assertRedirect('/services?utm=1')->assertStatus(301);

        $this->postJson('/api/admin/redirects', ['from_path' => '/no-such-page', 'to_url' => '/x', 'status_code' => 301])->assertStatus(422);
        $this->postJson('/api/admin/redirects', ['from_path' => '/a', 'to_url' => '/a', 'status_code' => 301])->assertStatus(422);
        $this->postJson('/api/admin/redirects', ['from_path' => '/b', 'to_url' => 'javascript:alert(1)', 'status_code' => 301])->assertStatus(422);
    }

    public function test_trailing_slash_is_redirected_when_enabled(): void
    {
        // (The HTTP test client strips trailing slashes itself, so the middleware is called directly.)
        $run = fn () => (new \App\Http\Middleware\CanonicalUrl)->handle(\Illuminate\Http\Request::create('/services/?a=1'), fn () => response('next'));

        $res = $run();
        $this->assertSame(301, $res->getStatusCode());
        $this->assertSame('http://localhost/services?a=1', $res->headers->get('Location'));

        Setting::put(['trailing_slash_redirect' => '0']);
        $this->assertSame(200, $run()->getStatusCode());
    }

    // ---- contact form ----------------------------------------------------------------

    public function test_contact_form_has_a_package_field_and_saves_it(): void
    {
        Mail::fake();
        Package::create(['name' => 'Growth', 'price' => '£799', 'period' => '/ month']);
        Package::create(['name' => 'Starter', 'price' => '£399', 'period' => '/ month']);

        $this->get('/services?package=Growth')->assertOk()
            ->assertSee('name="package"', false)
            ->assertSee('<option value="Growth" selected>', false)
            ->assertSee('<option value="Starter" >', false);

        $this->post('/quote', ['website' => 'https://example.com', 'email' => 'a@b.co', 'package' => 'Growth'])->assertRedirect();
        $this->post('/quote', ['website' => 'https://example.org', 'email' => 'c@d.co', 'package' => 'Fake plan'])->assertRedirect();

        $this->assertSame('Growth', Inquiry::where('email', 'a@b.co')->value('package'));
        $this->assertNull(Inquiry::where('email', 'c@d.co')->value('package'));
    }

    public function test_pricing_buttons_preselect_the_package(): void
    {
        Package::create(['name' => 'Growth', 'price' => '£799', 'period' => '/ month']);
        $this->get('/')->assertOk()->assertSee('services?package=Growth#contact', false);
    }

    // ---- footer, head & seo ----------------------------------------------------------

    public function test_footer_shows_social_links_and_email_only_when_set(): void
    {
        Setting::put(['contact_email' => '']);
        $this->get('/')->assertOk()->assertDontSee('aria-label="Social media"', false);

        $this->actAs('admin');
        $this->putJson('/api/admin/settings', ['values' => ['social_facebook' => 'facebook.com/backylinks', 'social_x' => 'https://x.com/backylinks', 'social_whatsapp' => '+92 300 1234567', 'social_email' => 'hi@backylinks.com']])->assertOk();

        $this->get('/')->assertOk()
            ->assertSee('aria-label="Social media"', false)
            ->assertSee('href="https://facebook.com/backylinks"', false)
            ->assertSee('href="https://x.com/backylinks"', false)
            ->assertSee('href="https://wa.me/923001234567"', false)
            ->assertSee('href="mailto:hi@backylinks.com"', false)
            ->assertDontSee('aria-label="Instagram"', false)
            ->assertSee('"sameAs"', false);
    }

    public function test_social_and_tracking_settings_are_validated(): void
    {
        $this->actAs('admin');
        $this->putJson('/api/admin/settings', ['values' => ['social_facebook' => 'javascript:alert(1)']])->assertStatus(422)->assertJsonValidationErrors('values.social_facebook');
        $this->putJson('/api/admin/settings', ['values' => ['social_email' => 'nope']])->assertStatus(422);
        $this->putJson('/api/admin/settings', ['values' => ['ga_measurement_id' => 'UA-1']])->assertStatus(422);
        $this->putJson('/api/admin/settings', ['values' => ['google_verification' => '<meta name="x">']])->assertStatus(422);
        $this->putJson('/api/admin/settings', ['values' => ['ga_measurement_id' => 'G-ABCD1234', 'head_code' => '<script>var a=1;</script>']])->assertOk();

        $this->get('/')->assertSee("gtag('config','G-ABCD1234')", false)->assertSee('<script>var a=1;</script>', false);
    }

    public function test_post_page_has_seo_markup(): void
    {
        $author = User::factory()->create(['name' => 'Jane Author', 'role' => 'author']);
        Post::create($this->postData(['slug' => 'seo-post', 'status' => 'published', 'published_at' => now()->subDay(), 'author_id' => $author->id,
            'content' => '<p>Hi</p><img src="/a.png" alt="a">', 'cover_image' => '/storage/c.jpg', 'cover_alt' => 'cover']));

        $this->get('/blogs/seo-post')->assertOk()
            ->assertSee('BreadcrumbList', false)->assertSee('"Person"', false)->assertSee('Jane Author', false)
            ->assertSee('twitter:image"', false)->assertSee('og:image:alt', false)
            ->assertSee('loading="lazy" decoding="async"', false)
            ->assertSee('index, follow, max-image-preview:large', false);

        Post::where('slug', 'seo-post')->update(['noindex' => true, 'canonical_url' => 'https://other.test/x']);
        $this->get('/blogs/seo-post')->assertSee('noindex, nofollow', false)->assertSee('href="https://other.test/x"', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('seo-post', false);
    }

    public function test_sitemap_has_images_and_robots_supports_extra_rules(): void
    {
        Post::create($this->postData(['slug' => 'with-cover', 'status' => 'published', 'published_at' => now()->subDay(), 'cover_image' => '/storage/c.jpg', 'cover_alt' => 'A cover']));
        Setting::put(['robots_extra' => "Disallow: /private\nCrawl-delay: 5"]);

        $this->get('/sitemap.xml')->assertOk()->assertSee('<image:loc>', false)->assertSee('/storage/c.jpg', false)->assertSee('with-cover', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /private', false)->assertSee('Sitemap:', false)->assertSee('Disallow: /admin', false);
    }

    public function test_blogs_pagination_has_own_canonical_and_prev_next(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            Post::create($this->postData(['title' => "Post $i", 'slug' => "post-$i", 'status' => 'published', 'published_at' => now()->subMinutes($i)]));
        }
        $this->get('/blogs?page=2')->assertOk()
            ->assertSee('rel="canonical" href="'.url('/blogs?page=2').'"', false)
            ->assertSee('rel="prev"', false)->assertDontSee('rel="next"', false)->assertSee('Page 2', false);
        $this->get('/blogs')->assertSee('rel="next"', false);
    }

    public function test_post_seo_score_weights_total_100_and_flag_noindex(): void
    {
        $r = app(SeoScorer::class)->analyze(['title' => 'x', 'slug' => 'x', 'content' => '<p>a</p>']);
        $this->assertSame(100, array_sum(array_column($r['checks'], 'max')));

        $clean = app(SeoScorer::class)->analyze(['title' => 'x', 'slug' => 'x', 'content' => '<p>a</p>']);
        $noidx = app(SeoScorer::class)->analyze(['title' => 'x', 'slug' => 'x', 'content' => '<p>a</p>', 'noindex' => true]);
        $this->assertLessThan($clean['score'], $noidx['score']);
    }

    public function test_site_health_audit_totals_100_and_includes_technical_checks(): void
    {
        $r = app(\App\Services\SiteHealthAuditor::class)->run();
        $this->assertSame(100, array_sum(array_column($r['checks'], 'max')));
        $this->assertContains('Technical SEO', array_column($r['checks'], 'group'));
    }

    public function test_editor_image_upload_endpoint_uses_ckeditor_format(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actAs('author');

        $this->postJson('/api/admin/upload/editor', ['upload' => \Illuminate\Http\UploadedFile::fake()->createWithContent('a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='))])
            ->assertCreated()->assertJsonStructure(['url']);
        $this->postJson('/api/admin/upload/editor', ['upload' => \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertStatus(422)->assertJsonStructure(['error' => ['message']]);
    }
}
