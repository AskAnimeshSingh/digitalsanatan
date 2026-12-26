<?php

namespace Tests\Feature;

use App\Models as M;
use App\Services\I18n\ContentTranslator;
use App\Services\I18n\HtmlTranslator;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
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

    public function test_toggle_switches_the_whole_page_and_the_cache_keeps_languages_apart(): void
    {
        $this->get('/')->assertSee('Frequently Asked Questions')->assertSee('lang="en"', false);
        $this->withCookie('lang', 'hi')->get('/')->assertSee('अक्सर पूछे जाने वाले प्रश्न')->assertSee('lang="hi"', false)->assertDontSee('Frequently Asked Questions');
        $this->withCookie('lang', 'en')->get('/')->assertSee('Frequently Asked Questions')->assertDontSee('अक्सर पूछे');

        $this->get('/language/hi')->assertRedirect()->assertCookie('lang', 'hi');
        $this->get('/language/fr')->assertNotFound();
        $this->from('https://evil.example/x')->get('/language/en')->assertRedirect(url('/'));
    }

    public function test_user_and_admin_panels_and_validation_are_in_hindi(): void
    {
        $user = M\User::create(['name' => 'Devotee', 'email' => 'd@example.test', 'password' => 'password-123']);
        $this->withCookie('lang', 'hi')->actingAs($user)->get('/account')->assertSee('मेरे दान');
        $this->withCookie('lang', 'hi')->actingAs($this->admin())->get('/admin')->assertSee('कुल दान');
        $this->withCookie('lang', 'hi')->get('/admin/m/temples/create')->assertSee('मंदिर सहेजें');
        $this->asGuest();
        $this->withCookie('lang', 'hi')->from('/register')->post('/register', [])->assertSessionHasErrors(['name' => 'नाम भरना आवश्यक है।']);
    }

    public function test_translating_never_changes_what_a_form_sends(): void
    {
        app()->setLocale('hi');
        $html = '<select><option>Male</option><option value="x">Female</option></select><input value="Save"><textarea>Save</textarea><script>var a = "Save";</script><p translate="no">Save</p><p>Save</p>';

        $out = app(HtmlTranslator::class)->translate($html);

        $this->assertSame('<select><option value="Male">पुरुष</option><option value="x">महिला</option></select><input value="Save"><textarea>Save</textarea><script>var a = "Save";</script><p translate="no">Save</p><p>सहेजें</p>', $out);
    }

    public function test_content_added_by_admin_is_translated_automatically_and_can_be_corrected(): void
    {
        app(Settings::class)->set('translation.google_key', 'key', true);
        $hindi = ['A brand new temple' => 'एक बिल्कुल नया मंदिर', 'नया आयोजन' => 'New gathering'];
        Http::fake(['translation.googleapis.com/*' => fn (Request $r) => Http::response(['data' => ['translations' => array_map(fn ($q) => ['translatedText' => $hindi[$q] ?? "हिं {$q}"], $r['q'])]])]);

        $this->actingAs($this->admin())->post('/admin/m/temples', ['name' => 'A brand new temple', 'city' => 'Haridwar', 'state' => 'Uttarakhand', 'is_active' => 1])->assertSessionHasNoErrors();
        app(ContentTranslator::class)->translatePending();
        $temple = M\Temple::where('name', 'A brand new temple')->firstOrFail();
        $this->asGuest()->withCookie('lang', 'hi')->get("/temples/{$temple->slug}")->assertSee('एक बिल्कुल नया मंदिर');
        $this->withCookie('lang', 'en')->get("/temples/{$temple->slug}")->assertSee('A brand new temple')->assertDontSee('एक बिल्कुल नया मंदिर');

        $row = M\Translation::where('source', 'A brand new temple')->firstOrFail();
        $this->actingAs($this->admin())->put("/admin/m/translations/{$row->id}", ['value' => 'हमारा नया मंदिर'])->assertSessionHasNoErrors();
        $this->asGuest()->withCookie('lang', 'hi')->get("/temples/{$temple->slug}")->assertSee('हमारा नया मंदिर');

        // Content typed in Hindi shows in English on the English site.
        M\MenuItem::create(['location' => 'footer_1', 'label' => 'नया आयोजन', 'url' => '/events', 'is_active' => true]);
        app(ContentTranslator::class)->translatePending();
        $this->withCookie('lang', 'en')->get('/')->assertSee('New gathering');
    }

    public function test_visitor_messages_are_never_sent_for_translation(): void
    {
        app(Settings::class)->set('translation.google_key', 'key', true);
        M\Translation::query()->delete();

        M\Enquiry::create(['reference' => 'E1', 'type' => 'contact', 'name' => 'Ram', 'mobile' => '9876543210', 'message' => 'A private matter']);

        $this->assertSame(0, M\Translation::count());
    }
}
