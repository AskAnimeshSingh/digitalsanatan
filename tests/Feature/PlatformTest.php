<?php

namespace Tests\Feature;

use App\Models as M;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test_secret';

    private const HOOK = 'whsec-Zq81Lm';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        setting('x'); // boot settings
        $s = app(Settings::class);
        $s->set('razorpay.test_key_id', 'rzp_test_x');
        $s->set('razorpay.test_key_secret', self::SECRET, true);
        $s->set('razorpay.webhook_secret', self::HOOK, true);
        Http::preventStrayRequests();
    }

    private function admin(): User
    {
        return User::where('is_staff', true)->firstOrFail();
    }

    private function devotee(string $email = 'd@example.test'): User
    {
        return User::create(['name' => 'Devotee', 'email' => $email, 'password' => 'password-123']);
    }

    private function fakeRazorpay(int $paise, string $status = 'captured'): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_1']),
            'api.razorpay.com/v1/payments/pay_1' => Http::response(['id' => 'pay_1', 'order_id' => 'order_1', 'amount' => $paise, 'currency' => 'INR', 'status' => $status, 'method' => 'upi']),
            'api.razorpay.com/v1/payments/pay_1/refund' => Http::response(['id' => 'rfnd_1', 'status' => 'processed']),
        ]);
    }

    private function book(array $override = [])
    {
        $service = Service::where('slug', 'rudrabhishek')->firstOrFail();

        return $this->post(route('book', $service), array_merge([
            'service_package_id' => $service->packages()->first()->id, 'booking_date' => now()->addDays(3)->toDateString(),
            'name' => 'Ram Sharma', 'mobile' => '9876543210', 'email' => 'ram@example.test', 'amount' => 1,
        ], $override));
    }

    private function sign(M\Payment $p): array
    {
        return ['razorpay_order_id' => 'order_1', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => hash_hmac('sha256', 'order_1|pay_1', self::SECRET)];
    }

    private function webhook(array $data, string $eventId, ?string $signature = null)
    {
        $raw = json_encode($data);

        return $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_EVENT_ID' => $eventId,
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature ?? hash_hmac('sha256', $raw, self::HOOK),
        ], $raw);
    }

    private function captured(int $paise): array
    {
        return ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_1', 'order_id' => 'order_1', 'amount' => $paise, 'currency' => 'INR', 'status' => 'captured']]]];
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/temples', '/pujas', '/pujas/rudrabhishek', '/chadhava', '/donate', '/ardh-kumbh-2027', '/sitemap.xml', '/about-us', '/login'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/does-not-exist')->assertNotFound();
    }

    public function test_price_comes_from_the_server_and_booking_is_confirmed_only_after_verification(): void
    {
        $this->fakeRazorpay(110000);
        $this->book()->assertRedirect();
        $booking = Booking::firstOrFail();
        $payment = M\Payment::firstOrFail();
        $this->assertSame('1100.00', $payment->amount);
        $this->assertSame('pending_payment', $booking->status);

        $this->post(route('payment.verify', $payment), ['razorpay_order_id' => 'order_1', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => 'forged']);
        $this->assertSame('pending_payment', $booking->refresh()->status);
        $this->assertSame(0, M\Receipt::count());

        $this->post(route('payment.verify', $payment), $this->sign($payment))->assertRedirect();
        $this->post(route('payment.verify', $payment), $this->sign($payment));
        $this->assertSame('confirmed', $booking->refresh()->status);
        $this->assertSame(1, M\Receipt::count());

        $this->get(route('payment.receipt', $payment))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        $this->fakeRazorpay(100);
        $this->book();
        $payment = M\Payment::firstOrFail();
        $this->post(route('payment.verify', $payment), $this->sign($payment));
        $this->assertSame('created', $payment->refresh()->status);
    }

    public function test_webhook_is_signed_and_idempotent(): void
    {
        $this->fakeRazorpay(110000);
        $this->book();
        $this->webhook($this->captured(110000), 'evt_1', 'bad')->assertStatus(400);
        $this->assertSame('created', M\Payment::first()->status);

        $this->webhook($this->captured(110000), 'evt_1')->assertOk();
        $this->webhook($this->captured(110000), 'evt_1')->assertOk();
        $this->webhook(['event' => 'order.paid'] + $this->captured(110000), 'evt_2')->assertOk();
        $this->assertSame('paid', M\Payment::first()->status);
        $this->assertSame(1, M\Receipt::count());
        $this->assertSame(1, M\BookingStatusHistory::where('status', 'confirmed')->count());

        $this->webhook(['event' => 'payment.failed'] + $this->captured(110000), 'evt_3')->assertOk();
        $this->assertSame('paid', M\Payment::first()->status);
    }

    public function test_refund_needs_password_and_cannot_exceed_the_payment(): void
    {
        $this->fakeRazorpay(110000);
        $this->book();
        $this->webhook($this->captured(110000), 'evt_1');
        $payment = M\Payment::first();
        $admin = $this->admin();
        $admin->update(['password' => 'secret-pass-1']);
        $url = route('admin.payments.refund', $payment);

        $this->actingAs($admin)->post($url, ['amount' => 1100, 'reason' => 'x', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->actingAs($admin)->post($url, ['amount' => 5000, 'reason' => 'x', 'password' => 'secret-pass-1'])->assertSessionHasErrors('amount');
        $this->actingAs($admin)->post($url, ['amount' => 1100, 'reason' => 'Cancelled', 'password' => 'secret-pass-1'])->assertSessionHasNoErrors();
        $this->assertSame('refunded', $payment->refresh()->status);
        $this->assertSame('refunded', Booking::first()->status);
        $this->assertSame('cancelled', M\Receipt::first()->status);
    }

    public function test_booking_rules_are_enforced(): void
    {
        $this->book(['booking_date' => now()->toDateString()])->assertSessionHasErrors('booking_date');
        Service::where('slug', 'rudrabhishek')->update(['daily_limit' => 1]);
        $this->fakeRazorpay(110000);
        $this->book()->assertRedirect();
        $this->book()->assertSessionHasErrors('booking_date');
    }

    public function test_donation_and_strangers_cannot_see_it(): void
    {
        $this->fakeRazorpay(50100);
        $this->post(route('donate.store'), ['amount' => 501, 'name' => 'Sita', 'mobile' => '9000000000', 'pan' => 'ABCDE1234F'])->assertRedirect();
        $donation = M\Donation::firstOrFail();
        $this->assertStringNotContainsString('ABCDE1234F', (string) $donation->getRawOriginal('pan'));
        $payment = M\Payment::firstOrFail();
        $this->post(route('payment.verify', $payment), $this->sign($payment));
        $this->assertSame('paid', $donation->refresh()->status);
        $this->assertStringContainsString('/DON/', M\Receipt::first()->number);

        $this->flushSession();
        $this->get(route('payment.receipt', $payment))->assertForbidden();
        $this->actingAs($this->devotee())->get(route('payment.status', $payment))->assertForbidden();
    }

    public function test_devotee_cannot_read_others_bookings_or_open_admin(): void
    {
        $this->fakeRazorpay(110000);
        $owner = $this->devotee('a@example.test');
        $this->actingAs($owner)->book();
        $reference = Booking::first()->reference;
        $this->actingAs($owner)->get('/account/booking/'.$reference)->assertOk();
        $this->actingAs($this->devotee('b@example.test'))->get('/account/booking/'.$reference)->assertNotFound();
        $this->actingAs($owner)->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_crud_sanitises_html_and_stores_webp(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin())->post('/admin/m/temples', [
            'name' => 'New Mandir', 'city' => 'Prayagraj', 'state' => 'UP', 'is_active' => 1,
            'history' => '<p onclick="x()">Old</p><script>alert(1)</script>',
            'image' => UploadedFile::fake()->image('a.jpg', 1200, 800),
        ])->assertSessionHasNoErrors();
        $temple = M\Temple::where('slug', 'new-mandir')->firstOrFail();
        $this->assertSame('<p>Old</p>', $temple->history);
        $this->assertStringEndsWith('.webp', $temple->image);
        Storage::disk('public')->assertExists($temple->image);

        $this->actingAs($this->admin())->post('/admin/m/temples', ['name' => 'Bad', 'city' => 'x', 'state' => 'y', 'image' => UploadedFile::fake()->create('s.php', 10, 'application/x-php')])
            ->assertSessionHasErrors('image');
    }

    public function test_admin_can_manage_packages(): void
    {
        $this->actingAs($this->admin())->post('/admin/m/pujas', [
            'title' => 'Ganga Puja', 'advance_days' => 1, 'requires_date' => 1, 'is_active' => 1,
            'packages' => [['name' => 'Single', 'price' => 251, 'max_members' => 1, 'is_active' => 1], ['name' => '', 'price' => '', 'max_members' => 1]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, Service::where('slug', 'ganga-puja')->firstOrFail()->packages()->count());
    }

    public function test_roles_limit_access(): void
    {
        $editor = $this->devotee('e@example.test');
        $editor->forceFill(['is_staff' => true])->save();
        $editor->assignRole('content-editor');
        $this->actingAs($editor)->get('/admin/m/temples')->assertOk();
        $this->actingAs($editor)->get('/admin/payments')->assertForbidden();
        $this->actingAs($editor)->get('/admin/settings')->assertForbidden();
    }

    public function test_secrets_are_encrypted_and_never_rendered(): void
    {
        $this->assertStringNotContainsString(self::SECRET, M\Setting::find('razorpay.test_key_secret')->value);
        $this->actingAs($this->admin())->get('/admin/settings/payments')->assertOk()->assertDontSee(self::SECRET)->assertDontSee(self::HOOK);
    }

    public function test_bell_shows_only_live_announcements(): void
    {
        M\Announcement::create(['title' => 'Live one', 'is_published' => true]);
        M\Announcement::create(['title' => 'Expired', 'is_published' => true, 'expires_at' => now()->subDay()]);
        M\Announcement::create(['title' => 'Scheduled', 'is_published' => true, 'publish_at' => now()->addDay()]);
        M\Announcement::create(['title' => 'Draft', 'is_published' => false]);
        $this->getJson('/me/state')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.title', 'Live one');
    }

    public function test_unverified_kumbh_dates_stay_private_and_registration_works(): void
    {
        M\KumbhDate::create(['title' => 'Secret Snan', 'date' => now()->addYear(), 'is_verified' => false]);
        $this->get('/ardh-kumbh-2027')->assertOk()->assertDontSee('Secret Snan');
        $this->post('/ardh-kumbh-2027/register', ['name' => 'A', 'mobile' => '9876543210', 'city' => 'Pune', 'state' => 'MH', 'country' => 'India', 'visitors' => 3])->assertSessionHasNoErrors();
        $this->assertSame(1, M\KumbhRegistration::count());
    }

    public function test_otp_cannot_open_a_staff_account(): void
    {
        $admin = $this->admin();
        M\OtpCode::create(['identifier' => $admin->email, 'code_hash' => bcrypt('123456'), 'expires_at' => now()->addMinute()]);
        $this->withSession(['otp.identifier' => $admin->email, 'otp.purpose' => 'login'])->post('/otp', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_cached_pages_get_a_fresh_csrf_token(): void
    {
        config(['app.page_cache_ttl' => 60]);
        $this->get('/pujas/rudrabhishek')->assertOk();
        $hit = $this->get('/pujas/rudrabhishek')->assertHeader('X-Page-Cache', 'HIT');
        $this->assertStringNotContainsString('__CSRF_TOKEN__', $hit->getContent());
        Service::where('slug', 'rudrabhishek')->first()->update(['title' => 'Renamed Puja']);
        $this->get('/pujas/rudrabhishek')->assertSee('Renamed Puja');
    }

    public function test_protocol_charge_is_taken_from_settings_and_can_be_switched_off(): void
    {
        $settings = app(Settings::class);
        $settings->set('protocol.fee', '2100');
        $settings->set('protocol.charge_enabled', '1');
        $form = ['name' => 'Ram', 'mobile' => '9999999999', 'city' => 'Kashi', 'state' => 'UP', 'country' => 'India', 'visitors' => 3, 'needs_protocol' => 1, 'amount' => 1];

        $this->post('/ardh-kumbh-2027/register', $form)->assertRedirectContains('/checkout');
        $this->assertDatabaseHas('payments', ['amount' => 6300, 'category' => 'kumbh', 'status' => 'created']);

        $settings->set('protocol.charge_enabled', '0');
        $this->post('/ardh-kumbh-2027/register', ['mobile' => '8888888888'] + $form)->assertSessionHas('status');
        $this->assertDatabaseCount('payments', 1);
        $this->get('/ardh-kumbh-2027/register?type=protocol')->assertOk()->assertDontSee('per person');
    }

    public function test_live_darshan_needs_login_and_opt_in(): void
    {
        app(Settings::class)->set('darshan.live_url', 'https://www.youtube.com/live/dQw4w9WgXcQ');
        $this->get('/daily-darshan')->assertRedirect('/login');

        $user = User::create(['name' => 'Sita', 'mobile' => '7777777777', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get('/daily-darshan')->assertOk()->assertDontSee('youtube-nocookie');
        $this->actingAs($user)->post('/daily-darshan', ['join' => 1])->assertRedirect('/daily-darshan');
        $this->actingAs($user)->get('/daily-darshan')->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ');
    }

    public function test_booking_total_includes_add_ons_and_gst_from_the_database(): void
    {
        $settings = app(Settings::class);
        foreach (['gst.enabled' => '1', 'gst.rate' => '18', 'gst.number' => '09ABCDE1234F1Z5'] as $key => $value) {
            $settings->set($key, $value);
        }
        $service = Service::create(['type' => 'chadhava', 'title' => 'Test Chadhava', 'slug' => 'test-chadhava', 'requires_date' => false]);
        $package = $service->packages()->create(['name' => 'Couple', 'price' => 500, 'max_members' => 2]);
        $addon = $service->addons()->create(['name' => 'Deep Daan', 'price' => 100]);
        $this->get('/chadhava/test-chadhava')->assertOk()->assertSee('Deep Daan')->assertSee('GST (18%)');

        $this->post("/book/{$service->id}", ['service_package_id' => $package->id, 'name' => 'Ram', 'mobile' => '9999999999', 'gender' => 'Male',
            'addons' => [$addon->id], 'family_members' => [['name' => 'Sita', 'gotra' => 'Kashyap']], 'amount' => 1])->assertRedirectContains('/checkout');

        $booking = Booking::latest('id')->first();
        $this->assertSame('708.00', (string) $booking->amount);
        $this->assertSame('Sita (Kashyap)', $booking->familySummary());

        $settings->set('gst.number', null);
        $this->assertSame(0.0, BookingService::gstRate());
    }
}
