<?php

use App\Http\Controllers\Admin as A;
use App\Http\Controllers as C;
use App\Http\Middleware\Localize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('language/{locale}', function (string $locale) {
    abort_unless(isset(Localize::LOCALES[$locale]), 404);
    // Only ever go back to a page of this site.
    $back = (string) request()->headers->get('referer');

    return redirect()->to(str_starts_with($back, url('/')) ? $back : url('/'))->withCookie(cookie()->forever('lang', $locale));
})->name('language');

Route::get('sitemap.xml', [C\SiteController::class, 'sitemap']);
Route::get('robots.txt', [C\SiteController::class, 'robots']);
Route::post('webhooks/razorpay', [C\PaymentController::class, 'webhook']);

Route::middleware('maintenance')->group(function () {
    // ----- Cacheable public pages -----
    Route::middleware(['track', 'page.cache'])->group(function () {
        Route::get('/', [C\SiteController::class, 'home'])->name('home');
        Route::middleware('throttle:60,1')->get('search', [C\SiteController::class, 'search'])->name('search');
        Route::get('gallery', [C\SiteController::class, 'gallery'])->name('gallery');
        Route::get('videos', [C\ReelController::class, 'videos'])->name('videos');
        Route::get('blogs', [C\ReelController::class, 'blogs'])->name('blogs.index');
        Route::get('blogs/{id}', [C\ReelController::class, 'blog'])->whereNumber('id')->name('blogs.show');
        Route::get('testimonials', [C\SiteController::class, 'testimonials'])->name('testimonials');
        Route::get('faqs', [C\SiteController::class, 'faqs'])->name('faqs');

        Route::get('temples', [C\CatalogController::class, 'temples'])->name('temples.index');
        Route::get('temples/{slug}', [C\CatalogController::class, 'temple'])->name('temples.show');
        Route::get('pujas', [C\CatalogController::class, 'services'])->defaults('type', 'puja')->name('pujas.index');
        Route::get('pujas/{slug}', [C\CatalogController::class, 'service'])->defaults('type', 'puja')->name('pujas.show');
        Route::get('chadhava', [C\CatalogController::class, 'services'])->defaults('type', 'chadhava')->name('chadhava.index');
        Route::get('chadhava/{slug}', [C\CatalogController::class, 'service'])->defaults('type', 'chadhava')->name('chadhava.show');
        Route::get('donate', [C\CatalogController::class, 'campaigns'])->name('donate.index');
        Route::get('donate/general', [C\CatalogController::class, 'campaign'])->name('donate.general');
        Route::get('donate/{slug}', [C\CatalogController::class, 'campaign'])->name('donate.show');
        Route::get('darshan', [C\CatalogController::class, 'darshan'])->name('darshan.index');
        Route::get('darshan/{id}', [C\CatalogController::class, 'darshanShow'])->whereNumber('id')->name('darshan.show');
        Route::get('events', [C\CatalogController::class, 'events'])->name('events.index');
        Route::get('events/{slug}', [C\CatalogController::class, 'event'])->name('events.show');
        Route::get('library', [C\CatalogController::class, 'library'])->name('library.index');
        Route::get('library/{slug}', [C\CatalogController::class, 'article'])->name('library.show');
        Route::get('yatra', [C\CatalogController::class, 'yatra'])->name('yatra.index');
        Route::get('yatra/{slug}', [C\CatalogController::class, 'yatraShow'])->name('yatra.show');
        Route::get('ardh-kumbh-2027', [C\CatalogController::class, 'kumbh'])->name('kumbh.index');
        Route::get('ardh-kumbh-2027/updates', [C\CatalogController::class, 'kumbhUpdates'])->name('kumbh.updates');
        Route::get('ardh-kumbh-2027/register', [C\EnquiryController::class, 'kumbhForm'])->name('kumbh.register');
        Route::get('ardh-kumbh-2027/seva/{slug}', [C\CatalogController::class, 'service'])->defaults('type', 'kumbh')->name('kumbh.seva.show');

        foreach (['contact' => 'contact', 'volunteer' => 'volunteer', 'priest' => 'priest-registration', 'donor' => 'become-a-donor', 'callback' => 'request-callback', 'yatra' => 'yatra-enquiry'] as $type => $path) {
            Route::get($path, [C\EnquiryController::class, 'form'])->defaults('type', $type)->name('enquiry.'.$type);
        }
    });

    Route::get('reels', fn () => redirect()->route('videos', [], 301));

    // Old 2028 links keep working.
    Route::get('ardh-kumbh-2028/{path?}', fn (Request $request, ?string $path = null) => redirect()->to(
        url(rtrim('ardh-kumbh-2027/'.$path, '/')).($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301,
    ))->where('path', '.*');

    Route::get('ardh-kumbh-2027/track', [C\EnquiryController::class, 'kumbhTrackForm'])->name('kumbh.track');
    Route::post('ardh-kumbh-2027/track', [C\EnquiryController::class, 'kumbhTrack'])->middleware('throttle:8,1');

    // ----- Devotee reels (signed in) -----
    Route::middleware('auth')->group(function () {
        Route::get('videos/upload', [C\ReelController::class, 'create'])->name('reels.create');
        Route::post('videos/upload', [C\ReelController::class, 'store'])->middleware('throttle:6,10')->name('reels.store');
    });

    // ----- Form submissions -----
    Route::middleware('throttle:15,1')->group(function () {
        foreach (['contact' => 'contact', 'volunteer' => 'volunteer', 'priest' => 'priest-registration', 'donor' => 'become-a-donor', 'callback' => 'request-callback', 'yatra' => 'yatra-enquiry'] as $type => $path) {
            Route::post($path, [C\EnquiryController::class, 'submit'])->defaults('type', $type);
        }
        Route::post('ardh-kumbh-2027/register', [C\EnquiryController::class, 'kumbhRegister']);
        Route::post('newsletter', [C\EnquiryController::class, 'subscribe'])->name('newsletter');
        Route::post('book/{service}', [C\BookingController::class, 'store'])->name('book');
        Route::post('donate', [C\BookingController::class, 'donate'])->name('donate.store');
        Route::post('events/{event}/register', [C\BookingController::class, 'register'])->name('events.register');
    });

    // ----- Payments -----
    Route::middleware('throttle:60,1')->prefix('payment/{payment}')->name('payment.')->group(function () {
        Route::get('checkout', [C\PaymentController::class, 'checkout'])->name('checkout');
        Route::post('verify', [C\PaymentController::class, 'verify'])->name('verify');
        Route::get('status', [C\PaymentController::class, 'status'])->name('status');
        Route::get('receipt', [C\PaymentController::class, 'receipt'])->name('receipt');
    });

    // ----- Daily Darshan (signed in) -----
    Route::middleware('auth')->group(function () {
        Route::get('daily-darshan', [C\DarshanController::class, 'show'])->middleware('track')->name('darshan.live');
        Route::post('daily-darshan', [C\DarshanController::class, 'update'])->middleware('throttle:15,1');
    });

    // ----- Notification bell -----
    Route::get('me/state', [C\BellController::class, 'state'])->middleware('throttle:60,1')->name('me.state');
    Route::post('me/read', [C\BellController::class, 'read'])->middleware('throttle:30,1')->name('me.read');
    Route::get('announcements', [C\BellController::class, 'index'])->name('announcements.index');
    Route::get('announcements/{id}', [C\BellController::class, 'show'])->whereNumber('id')->name('announcements.show');
});

// ----- Authentication -----
Route::middleware('guest')->group(function () {
    Route::get('login', [C\AuthController::class, 'showLogin'])->name('login');
    Route::view('register', 'auth.register')->name('register');
    Route::view('forgot-password', 'auth.forgot')->name('password.request');
    Route::get('reset-password/{token}', fn (string $token) => view('auth.reset', ['token' => $token]))->name('password.reset');
    Route::get('otp', [C\AuthController::class, 'otpForm'])->name('otp.verify');

    Route::middleware('throttle:8,1')->group(function () {
        Route::post('login', [C\AuthController::class, 'login']);
        Route::post('register', [C\AuthController::class, 'register']);
        Route::post('otp/request', [C\AuthController::class, 'otpRequest'])->name('otp.request');
        Route::post('otp', [C\AuthController::class, 'otpVerify']);
        Route::post('forgot-password', [C\AuthController::class, 'sendReset'])->name('password.email');
        Route::post('reset-password', [C\AuthController::class, 'reset'])->name('password.update');
    });
});
Route::post('logout', [C\AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ----- Devotee account -----
Route::middleware(['auth', 'throttle:60,1'])->prefix('account')->group(function () {
    Route::get('booking/{reference}', [C\AccountController::class, 'booking'])->name('account.booking');
    Route::post('profile', [C\AccountController::class, 'profile'])->name('account.profile');
    Route::post('password', [C\AccountController::class, 'password'])->name('account.password');
    Route::post('members', [C\AccountController::class, 'addMember'])->name('account.members');
    Route::post('addresses', [C\AccountController::class, 'addAddress'])->name('account.addresses');
    Route::delete('{what}/{id}', [C\AccountController::class, 'remove'])->name('account.remove');
    Route::post('favorite/{type}/{id}', [C\AccountController::class, 'favorite'])->name('account.favorite');
    Route::get('{tab?}', [C\AccountController::class, 'show'])->name('account');
});

// ----- Admin -----
Route::get('admin/login', fn () => auth()->user()?->is_staff && auth()->user()->is_active ? redirect()->route('admin.dashboard') : view('auth.admin-login'))->name('admin.login');
Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [A\DashboardController::class, 'index'])->name('dashboard');
    Route::get('analytics', [A\DashboardController::class, 'analytics'])->middleware('can:analytics.view')->name('analytics');
    Route::middleware('can:reports.view')->group(function () {
        Route::get('reports', [A\DashboardController::class, 'reports'])->name('reports');
        Route::get('reports/{report}', [A\DashboardController::class, 'report'])->name('report');
    });

    Route::get('bookings', [A\BookingController::class, 'index'])->middleware('can:bookings.view')->name('bookings.index');
    Route::get('bookings/export', [A\BookingController::class, 'export'])->middleware('can:bookings.view')->name('bookings.export');
    Route::get('bookings/{booking}', [A\BookingController::class, 'show'])->middleware('can:bookings.view')->name('bookings.show');
    Route::put('bookings/{booking}', [A\BookingController::class, 'update'])->middleware('can:bookings.manage')->name('bookings.update');

    Route::middleware('can:payments.view')->group(function () {
        Route::get('payments', [A\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [A\PaymentController::class, 'show'])->name('payments.show');
    });
    Route::middleware('can:payments.manage')->group(function () {
        Route::post('payments/{payment}/refund', [A\PaymentController::class, 'refund'])->name('payments.refund');
        Route::post('payments/{payment}/sync', [A\PaymentController::class, 'sync'])->name('payments.sync');
        Route::post('payments/{payment}/reconcile', [A\PaymentController::class, 'reconcile'])->name('payments.reconcile');
        Route::post('receipts/{receipt}', [A\PaymentController::class, 'reissue'])->name('receipts.update');
    });

    Route::middleware('can:settings.manage')->group(function () {
        Route::post('settings/test', [A\SettingsController::class, 'test'])->middleware('throttle:5,1')->name('settings.test');
        Route::get('settings/{tab?}', [A\SettingsController::class, 'edit'])->name('settings');
        Route::put('settings/{tab}', [A\SettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('can:users.manage')->group(function () {
        Route::get('users', [A\UserController::class, 'index'])->name('users.index');
        Route::get('users/export', [A\UserController::class, 'export'])->name('users.export');
        Route::get('users/create', [A\UserController::class, 'form'])->name('users.create');
        Route::post('users', [A\UserController::class, 'save'])->name('users.store');
        Route::get('users/{user}/edit', [A\UserController::class, 'form'])->name('users.edit');
        Route::put('users/{user}', [A\UserController::class, 'save'])->name('users.update');
    });
    Route::get('roles', [A\UserController::class, 'roles'])->name('roles');
    Route::post('roles', [A\UserController::class, 'saveRoles'])->name('roles.save');

    Route::get('community-posts/{post}/media', [A\CommunityPostController::class, 'media'])->middleware('can:community-posts.view')->name('community-posts.media');

    Route::controller(A\ResourceController::class)->prefix('m/{resource}')->name('resource.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('export', 'export')->name('export');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{id}', 'edit')->whereNumber('id')->name('edit');
        Route::put('{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
});

// CMS pages are matched last.
Route::get('{slug}', [C\SiteController::class, 'page'])->where('slug', '[a-z0-9-]+')
    ->middleware(['maintenance', 'track', 'page.cache'])->name('page');
