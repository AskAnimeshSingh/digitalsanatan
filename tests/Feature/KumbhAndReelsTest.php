<?php

namespace Tests\Feature;

use App\Models as M;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KumbhAndReelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_kumbh_is_at_haridwar_in_2027_and_unverified_dates_stay_hidden(): void
    {
        $this->get('/ardh-kumbh-2027')->assertOk()->assertSee('Ardh Kumbh 2027, Haridwar')->assertSee('What we help with')->assertDontSee('Prayagraj')->assertDontSee('Mauni Amavasya Snan');
        $this->get('/ardh-kumbh-2028/register?type=protocol')->assertStatus(301)->assertRedirectContains('/ardh-kumbh-2027/register?type=protocol');
        $this->assertSame(11, M\KumbhDate::count());
    }

    public function test_puja_and_chadhava_are_not_in_the_header_or_home_page(): void
    {
        $this->get('/')->assertOk()->assertDontSee('href="'.url('pujas').'"', false)->assertDontSee('href="'.url('chadhava').'"', false)->assertSee('Live Darshan');
    }

    public function test_protocol_request_is_tracked_only_with_matching_mobile(): void
    {
        $this->post('/ardh-kumbh-2027/register', ['name' => 'Sita', 'mobile' => '9876543210', 'city' => 'Pune', 'state' => 'MH', 'country' => 'India', 'visitors' => 2, 'senior_citizens' => 3])
            ->assertSessionHasErrors('senior_citizens');
        $this->post('/ardh-kumbh-2027/register', ['name' => 'Sita', 'mobile' => '9876543210', 'city' => 'Pune', 'state' => 'MH', 'country' => 'India', 'visitors' => 2, 'senior_citizens' => 1, 'needs_wheelchair' => 1, 'arrival_mode' => 'train']);
        $registration = M\KumbhRegistration::firstOrFail();
        $this->assertTrue($registration->needs_wheelchair);
        $registration->update(['coordinator_name' => 'Ravi Coordinator']);

        $this->post('/ardh-kumbh-2027/track', ['reference' => $registration->reference, 'mobile' => '9000000000'])->assertSessionHasErrors('reference');
        $this->post('/ardh-kumbh-2027/track', ['reference' => $registration->reference, 'mobile' => '9876543210'])->assertOk()->assertSee('Ravi Coordinator');
    }

    public function test_reel_is_private_until_an_admin_approves_it(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $devotee = M\User::create(['name' => 'Devotee Ram', 'email' => 'r@example.test', 'password' => 'password-123']);
        $this->post('/videos/upload')->assertRedirect(route('login'));
        $this->actingAs($devotee)->post('/videos/upload', ['title' => 'Aarti', 'consent' => 1, 'file' => UploadedFile::fake()->create('x.php', 1, 'text/x-php')])->assertSessionHasErrors('file');
        $this->actingAs($devotee)->post('/videos/upload', ['title' => 'Evening Aarti', 'consent' => 1, 'file' => UploadedFile::fake()->image('a.jpg', 600, 900)])->assertSessionHasNoErrors();

        $post = M\CommunityPost::firstOrFail();
        Storage::disk('local')->assertExists($post->path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->actingAs($devotee)->get('/gallery')->assertDontSee('Evening Aarti');
        $this->actingAs($devotee)->get(route('admin.community-posts.media', $post))->assertRedirect();

        $admin = M\User::where('is_staff', true)->firstOrFail();
        $this->actingAs($admin)->put("/admin/m/community-posts/{$post->id}", ['status' => 'approved', 'title' => 'Evening Aarti'])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($post->refresh()->path);
        $this->get('/gallery')->assertSee('Evening Aarti');

        $this->actingAs($admin)->put("/admin/m/community-posts/{$post->id}", ['status' => 'rejected', 'title' => 'Evening Aarti'])->assertSessionHasNoErrors();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get('/gallery')->assertDontSee('Evening Aarti');
    }
}
