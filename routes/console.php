<?php

use App\Models\Booking;
use App\Models\EventRegistration;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Translation;
use App\Models\User;
use App\Services\BookingService;
use App\Services\I18n\ContentTranslator;
use App\Services\Notifier;
use App\Services\OtpService;
use App\Services\PaymentService;
use App\Services\Razorpay;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('payments:reconcile', function (PaymentService $service) {
    // Catches payments where both the browser callback and the webhook were lost.
    Payment::where('status', 'created')->whereNotNull('razorpay_order_id')
        ->whereBetween('created_at', [now()->subDay(), now()->subMinutes(5)])
        ->orderBy('id')->limit(200)->get()
        ->each(function ($payment) use ($service) {
            try {
                $service->sync($payment);
            } catch (Throwable $e) {
                report($e);
            }
        });
})->purpose('Check open payments with Razorpay');

Artisan::command('app:cleanup', function (BookingService $bookings) {
    OtpCode::where('expires_at', '<', now()->subDay())->delete();
    Booking::where('status', 'pending_payment')->where('created_at', '<', now()->subDays(2))->limit(500)->get()
        ->each(fn ($b) => $bookings->setStatus($b, 'cancelled', 'Payment not completed', null, false));
})->purpose('Expire old OTPs and unpaid bookings');

Artisan::command('events:remind', function (Notifier $notifier) {
    EventRegistration::with('event')->where('status', 'confirmed')
        ->whereHas('event', fn ($q) => $q->whereDate('starts_at', today()->addDay()))
        ->chunkById(200, fn ($rows) => $rows->each(fn ($r) => $notifier->send('event_reminder',
            ['name' => $r->name, 'reference' => $r->reference, 'service' => $r->event->title, 'date' => $r->event->starts_at->format('d M Y, h:i A')], $r->email, $r->mobile)));
})->purpose('Remind registrants a day before an event');

Artisan::command('translations:run', function (ContentTranslator $translator) {
    foreach ([...array_keys(ContentTranslator::FIELDS), Setting::class] as $model) {
        $model::query()->lazy(200)->each(fn ($record) => $translator->register($record));
    }
    $done = $translator->translatePending(2000);
    $this->info("Translated {$done} line(s). Waiting: ".Translation::where('is_done', false)->count());
    if (! $translator->configured()) {
        $this->line('Add a Google Cloud Translation key in Settings > Languages to translate automatically.');
    }
})->purpose('Find content without a translation and translate it');
Schedule::command('translations:run')->hourly()->withoutOverlapping();

// One cron entry is enough on small servers; use a supervised queue:work in production.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::command('events:remind')->dailyAt('09:00');
Schedule::command('payments:reconcile')->everyTenMinutes()->withoutOverlapping();
Schedule::command('app:cleanup')->daily();
Schedule::command('queue:prune-failed --hours=336')->weekly();

Artisan::command('app:production-check', function () {
    $db = config('database.connections.'.config('database.default'));
    $checks = [
        'APP_ENV is production' => app()->isProduction(),
        'APP_DEBUG is off' => ! config('app.debug'),
        'APP_URL uses https' => str_starts_with((string) config('app.url'), 'https://'),
        'Session cookie is sent over https only' => (bool) config('session.secure'),
        'Database user is not root and has a password' => ($db['username'] ?? '') !== 'root' && filled($db['password'] ?? null),
        'No staff account uses a well known password' => User::where('is_staff', true)->get()
            ->every(fn ($u) => ! Hash::check('password', $u->password) && ! Hash::check('12345678', $u->password)),
        'Test admin admin@gmail.com is removed or disabled' => ! User::where('email', 'admin@gmail.com')->where('is_active', true)->exists(),
        'Razorpay live keys saved and mode is live' => setting('razorpay.mode') === 'live' && app(Razorpay::class)->configured(),
        'Razorpay webhook secret saved' => filled(setting('razorpay.webhook_secret')),
        'SMTP saved' => filled(setting('mail.host')),
        'Mobile OTP (WhatsApp or SMS) saved' => app(OtpService::class)->channels('9999999999') !== [],
    ];
    foreach ($checks as $label => $ok) {
        $ok ? $this->info('PASS  '.$label) : $this->error('FAIL  '.$label);
    }
    $this->line('Also required: a cron entry running "php artisan schedule:run" every minute, and database backups.');

    return in_array(false, $checks, true) ? 1 : 0;
})->purpose('Report settings that are unsafe or missing before going live');
