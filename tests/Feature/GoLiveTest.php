<?php

namespace Tests\Feature;

use App\Models as M;
use App\Services\Notifier;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoLiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Guests are served from the page cache, as on the live site.
        config(['app.page_cache_ttl' => 300]);
        Http::preventStrayRequests();
    }

    private function admin(): M\User
    {
        return M\User::where('is_staff', true)->firstOrFail();
    }

    private function asGuest(): static
    {
        auth()->logout();
        $this->flushSession();

        return $this;
    }

    public function test_admin_changes_show_on_the_cached_website(): void
    {
        $this->get('/')->assertOk()->assertDontSee('New footer words');

        $this->actingAs($this->admin())->put('/admin/settings/general', [
            'site__name' => 'Sanatan Mandir Foundation', 'footer__about' => 'New footer words', 'footer__heading_1' => 'Our Trust',
            'contact__phone' => '9000011111', 'social__youtube' => 'https://youtube.com/@example',
        ])->assertSessionHasNoErrors();
        $this->asGuest()->get('/')->assertSee('New footer words')->assertSee('Our Trust')->assertSee('9000011111')->assertSee('https://youtube.com/@example');

        $this->actingAs($this->admin())->post('/admin/m/menus', ['location' => 'footer_2', 'label' => 'Brand New Link', 'url' => '/contact', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->asGuest()->get('/')->assertSee('Brand New Link');

        $page = M\Page::where('slug', 'about-us')->firstOrFail();
        $this->get('/about-us')->assertOk();
        $this->actingAs($this->admin())->put("/admin/m/pages/{$page->id}", ['title' => 'About Us', 'slug' => 'about-us', 'status' => 'published', 'body' => '<p>Edited by admin</p><script>alert(1)</script>'])->assertSessionHasNoErrors();
        $this->asGuest()->get('/about-us')->assertSee('Edited by admin')->assertDontSee('alert(1)', false);

        $this->actingAs($this->admin())->post('/admin/m/gallery', ['type' => 'video', 'title' => 'Admin Added Video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->asGuest()->get('/videos')->assertSee('Admin Added Video');
        $this->get('/')->assertSee('Admin Added Video');
    }

    public function test_email_and_whatsapp_notifications_are_sent_once_keys_are_saved(): void
    {
        setting('x');
        $settings = app(Settings::class);
        $settings->set('whatsapp.token', 'token', true);
        $settings->set('whatsapp.phone_id', '12345');
        M\NotificationTemplate::where('key', 'welcome')->update(['whatsapp_enabled' => true, 'whatsapp_template' => 'welcome_msg']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => []])]);

        app(Notifier::class)->send('welcome', ['name' => 'Ram'], 'ram@example.test', '9876543210');

        $this->assertCount(1, app('mailer')->getSymfonyTransport()->messages());
        Http::assertSent(fn (Request $r) => $r['to'] === '919876543210' && $r['template']['name'] === 'welcome_msg'
            && ! str_contains($r['template']['components'][0]['parameters'][0]['text'], "\n"));
    }

    public function test_mobile_otp_goes_by_whatsapp_and_removes_access_set_before_the_number_was_proven(): void
    {
        setting('x');
        $settings = app(Settings::class);
        $settings->set('whatsapp.token', 'token', true);
        $settings->set('whatsapp.phone_id', '12345');
        $settings->set('whatsapp.otp_template', 'login_code');
        $code = null;
        Http::fake(function (Request $r) use (&$code) {
            $code = $r['template']['components'][0]['parameters'][0]['text'];

            return Http::response([]);
        });
        // Somebody registers with a number that is not theirs.
        $impostor = M\User::create(['name' => 'Impostor', 'mobile' => '9876500000', 'email' => 'i@example.test', 'password' => 'attacker-pass']);

        $this->post('/otp/request', ['identifier' => '9876500000'])->assertRedirect(route('otp.verify'));
        Http::assertSent(fn (Request $r) => $r['template']['name'] === 'login_code' && $r['template']['components'][1]['sub_type'] === 'url');
        $this->post('/otp', ['code' => $code])->assertRedirect(route('account'));

        $this->assertNotNull($impostor->refresh()->mobile_verified_at);
        $this->assertFalse(Hash::check('attacker-pass', $impostor->password));
    }

    public function test_password_login_works_and_locks_after_repeated_failures(): void
    {
        $user = M\User::create(['name' => 'Devotee', 'email' => 'd@example.test', 'password' => 'right-password']);
        $this->post('/login', ['identifier' => 'd@example.test', 'password' => 'right-password'])->assertRedirect(route('account'));
        $this->asGuest();
        foreach (range(1, 10) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post('/login', ['identifier' => 'd@example.test', 'password' => 'wrong']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->post('/login', ['identifier' => 'd@example.test', 'password' => 'right-password'])->assertSessionHasErrors('identifier');
        $this->assertGuest();
        $this->assertNotNull($user);
    }

    public function test_blog_is_public_only_after_approval_and_shows_no_html(): void
    {
        $user = M\User::create(['name' => 'Writer', 'email' => 'w@example.test', 'password' => 'password-123']);
        $body = str_repeat('A lovely morning at the ghat. ', 5).'<script>alert(1)</script>';
        $this->actingAs($user)->post('/videos/upload', ['kind' => 'blog', 'title' => 'My Morning', 'body' => $body, 'consent' => 1])->assertSessionHasNoErrors();
        $post = M\CommunityPost::firstOrFail();
        $this->asGuest()->get("/blogs/{$post->id}")->assertNotFound();

        $this->actingAs($this->admin())->put("/admin/m/community-posts/{$post->id}", ['status' => 'approved', 'title' => 'My Morning', 'body' => $post->body])->assertSessionHasNoErrors();
        $this->asGuest()->get("/blogs/{$post->id}")->assertOk()->assertSee('My Morning')->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/blogs')->assertSee('My Morning');
        $this->get('/sitemap.xml')->assertOk()->assertSee("/blogs/{$post->id}");
        $this->get('/reels')->assertRedirect(route('videos'));
    }

    public function test_every_form_of_the_site_renders(): void
    {
        foreach (['/', '/videos', '/blogs', '/gallery', '/login', '/register', '/ardh-kumbh-2027'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->admin())->get('/videos/upload')->assertOk();
        $this->get('/admin/settings/messaging')->assertOk()->assertSee('WhatsApp login OTP template name');
        $this->artisan('app:production-check')->assertFailed();
    }
}
