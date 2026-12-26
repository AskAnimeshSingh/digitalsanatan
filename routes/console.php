<?php

use App\Models\Booking;
use App\Models\EventRegistration;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Services\BookingService;
use App\Services\Notifier;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Artisan;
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

// One cron entry is enough on small servers; use a supervised queue:work in production.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::command('events:remind')->dailyAt('09:00');
Schedule::command('payments:reconcile')->everyTenMinutes()->withoutOverlapping();
Schedule::command('app:cleanup')->daily();
Schedule::command('queue:prune-failed --hours=336')->weekly();
