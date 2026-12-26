<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Donation;
use App\Models\EventRegistration;
use App\Models\KumbhRegistration;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Throwable;

/** The only place where money state changes. */
class PaymentService
{
    public function __construct(private Razorpay $razorpay, private ReceiptService $receipts, private Notifier $notifier) {}

    public static function paise(float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** Creates the internal pending payment and its Razorpay order. The amount is always the stored one. */
    public function createFor(Model $payable, string $category): Payment
    {
        $payment = $payable->payments()->create([
            'user_id' => $payable->user_id,
            'category' => $category,
            'amount' => $payable->amount,
            'currency' => 'INR',
            'mode' => $this->razorpay->mode(),
        ]);

        return $this->ensureOrder($payment);
    }

    public function ensureOrder(Payment $payment): Payment
    {
        // Two tabs must not create two orders: money paid on the overwritten one could not be matched.
        return Cache::lock('payment-order:'.$payment->id, 30)->block(25, fn () => $this->createOrder($payment->refresh()));
    }

    private function createOrder(Payment $payment): Payment
    {
        if ($payment->razorpay_order_id || $payment->status !== 'created') {
            return $payment;
        }
        try {
            $order = $this->razorpay->createOrder(self::paise($payment->amount), $payment->public_id, $payment->currency);
            $payment->update(['razorpay_order_id' => $order['id'], 'error' => null]);
        } catch (Throwable $e) {
            report($e);
            $payment->update(['error' => 'Order creation failed']);
        }

        return $payment;
    }

    /** Checkout callback: signature AND a server-to-server lookup must both agree. */
    public function verifyCheckout(Payment $payment, string $orderId, string $paymentId, string $signature): Payment
    {
        if ($orderId !== $payment->razorpay_order_id || ! $this->razorpay->validCheckoutSignature($orderId, $paymentId, $signature)) {
            Log::warning('Razorpay signature mismatch', ['payment' => $payment->public_id]);
            throw ValidationException::withMessages(['payment' => 'Payment verification failed.']);
        }

        try {
            $remote = $this->razorpay->payment($paymentId);
            if (($remote['status'] ?? '') === 'authorized') {
                $remote = $this->razorpay->capture($paymentId, self::paise($payment->amount), $payment->currency);
            }
        } catch (Throwable $e) {
            report($e);

            return $payment; // stays pending; webhook or reconciliation will settle it
        }

        return $this->applyRemote($payment, $remote);
    }

    public function applyRemote(Payment $payment, array $remote): Payment
    {
        if (($remote['order_id'] ?? null) !== $payment->razorpay_order_id
            || (int) ($remote['amount'] ?? -1) !== self::paise($payment->amount)
            || ($remote['currency'] ?? '') !== $payment->currency) {
            Log::critical('Razorpay payment does not match internal record', ['payment' => $payment->public_id, 'remote' => $remote['id'] ?? null]);
            throw ValidationException::withMessages(['payment' => 'Payment details do not match. Our team has been alerted.']);
        }

        return match ($remote['status'] ?? '') {
            'captured' => $this->markPaid($payment, $remote),
            'failed' => $this->markFailed($payment, $remote['error_description'] ?? 'Payment failed'),
            default => $payment,
        };
    }

    public function markPaid(Payment $payment, array $remote): Payment
    {
        return DB::transaction(function () use ($payment, $remote) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (in_array($payment->status, ['paid', 'refunded', 'partially_refunded'], true)) {
                return $payment; // already processed: idempotent
            }

            $payment->update([
                'status' => 'paid',
                'razorpay_payment_id' => $remote['id'],
                'method' => $remote['method'] ?? null,
                'fee' => isset($remote['fee']) ? $remote['fee'] / 100 : null,
                'tax' => isset($remote['tax']) ? $remote['tax'] / 100 : null,
                'error' => null,
                'paid_at' => now(),
            ]);

            $this->fulfil($payment->payable);
            $receipt = $this->receipts->issue($payment);

            DB::afterCommit(fn () => $this->notifyPaid($payment, $receipt->id));

            return $payment;
        }, 3);
    }

    public function markFailed(Payment $payment, string $error): Payment
    {
        $changed = Payment::whereKey($payment->id)->where('status', 'created')
            ->update(['status' => 'failed', 'error' => mb_substr($error, 0, 250), 'updated_at' => now()]);

        if ($changed) {
            $p = $payment->payable;
            $this->notifier->send('payment_failed', ['name' => $p->name, 'amount' => money($payment->amount), 'reference' => $p->reference],
                $p->email, $p->mobile, $payment->user);
        }

        return $payment->refresh();
    }

    private function fulfil(Model $payable): void
    {
        if ($payable instanceof Booking) {
            app(BookingService::class)->setStatus($payable, 'payment_successful', 'Payment verified', null, false);
            app(BookingService::class)->setStatus($payable, 'confirmed', 'Booking confirmed', null, false);
        } elseif ($payable instanceof Donation) {
            $payable->update(['status' => 'paid', 'paid_at' => now()]);
        } elseif ($payable instanceof EventRegistration) {
            $payable->update(['status' => 'confirmed']);
        }
    }

    private function notifyPaid(Payment $payment, int $receiptId): void
    {
        $p = $payment->payable;
        $key = match (true) {
            $p instanceof Donation => 'donation_received',
            $p instanceof Booking => $p->type === 'chadhava' ? 'chadhava_confirmed' : 'booking_confirmed',
            default => 'payment_success',
        };
        $url = URL::signedRoute('payment.status', $payment->public_id);

        try {
            $this->notifier->send($key, [
                'name' => $p->name, 'amount' => money($payment->amount), 'reference' => $p->reference,
                'service' => match (true) {
                    $p instanceof Booking => $p->service_title,
                    $p instanceof Donation => $p->campaign->title ?? 'General Donation',
                    $p instanceof KumbhRegistration => 'Ardh Kumbh protocol assistance',
                    default => $p->event->title,
                },
                'date' => $p instanceof Booking && $p->booking_date ? $p->booking_date->format('d M Y') : '',
                'link' => $url,
            ], $p->email, $p->mobile, $payment->user, $url, $receiptId);
        } catch (Throwable $e) {
            report($e); // a notification problem must never undo a successful payment
        }
    }

    public function refund(Payment $payment, float $amount, ?string $reason, ?int $userId): Refund
    {
        $refund = DB::transaction(function () use ($payment, $amount, $reason, $userId) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['paid', 'partially_refunded'], true)) {
                throw ValidationException::withMessages(['amount' => 'Only a paid transaction can be refunded.']);
            }
            $already = (float) $locked->refunds()->where('status', '!=', 'failed')->sum('amount');
            if ($amount <= 0 || self::paise($amount) > self::paise($locked->amount) - self::paise($already)) {
                throw ValidationException::withMessages(['amount' => 'Refund amount exceeds the refundable balance of '.money($locked->amount - $already).'.']);
            }

            return $locked->refunds()->create(['amount' => $amount, 'reason' => $reason, 'user_id' => $userId, 'status' => 'initiated']);
        });

        try {
            $remote = $this->razorpay->refund($payment->razorpay_payment_id, self::paise($amount), 'rf_'.$refund->id.'_'.$payment->public_id);
        } catch (Throwable $e) {
            report($e);
            $refund->update(['status' => 'failed']);
            throw ValidationException::withMessages(['amount' => 'Razorpay rejected the refund. Check the Razorpay dashboard and try again.']);
        }

        $refund->update(['razorpay_refund_id' => $remote['id']]);
        if ($payment->payable instanceof Booking) {
            app(BookingService::class)->setStatus($payment->payable, 'refund_initiated', $reason, $userId);
        }
        $this->settleRefund($refund, $remote['status'] ?? 'pending');

        return $refund->refresh();
    }

    public function settleRefund(Refund $refund, string $remoteStatus): void
    {
        if (! in_array($remoteStatus, ['processed', 'failed'], true)) {
            return;
        }
        DB::transaction(function () use ($refund, $remoteStatus) {
            $payment = Payment::whereKey($refund->payment_id)->lockForUpdate()->firstOrFail();
            $refund = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();
            if ($refund->status === 'processed' || $refund->status === $remoteStatus) {
                return;
            }
            $refund->update(['status' => $remoteStatus]);
            if ($remoteStatus !== 'processed') {
                return;
            }

            $total = (float) $payment->refunds()->where('status', 'processed')->sum('amount');
            $full = self::paise($total) >= self::paise($payment->amount);
            $payment->update(['status' => $full ? 'refunded' : 'partially_refunded']);

            $payable = $payment->payable;
            if ($full) {
                if ($payable instanceof Booking) {
                    app(BookingService::class)->setStatus($payable, 'refunded', 'Refund processed', null, false);
                } else {
                    $payable->update(['status' => $payable instanceof KumbhRegistration ? 'closed' : 'refunded']);
                }
                $payment->receipt?->update(['status' => 'cancelled', 'cancel_reason' => 'Payment refunded']);
            }

            DB::afterCommit(fn () => $this->notifier->send('refund_update',
                ['name' => $payable->name, 'amount' => money($refund->amount), 'reference' => $payable->reference, 'status' => 'processed'],
                $payable->email, $payable->mobile, $payment->user));
        });
    }

    /** Pulls the truth from Razorpay for a payment that is still open. */
    public function sync(Payment $payment): Payment
    {
        if (! $payment->razorpay_order_id || ! in_array($payment->status, ['created', 'failed'], true)) {
            return $payment;
        }
        foreach ($this->razorpay->orderPayments($payment->razorpay_order_id) as $remote) {
            if (($remote['status'] ?? '') === 'captured') {
                return $this->applyRemote($payment, $remote);
            }
        }

        return $payment;
    }

    /** Signature must already be verified by the caller. */
    public function handleWebhook(array $data): void
    {
        $event = $data['event'] ?? '';

        if (in_array($event, ['payment.captured', 'order.paid', 'payment.failed'], true)) {
            $remote = $data['payload']['payment']['entity'] ?? null;
            $payment = $remote ? Payment::where('razorpay_order_id', $remote['order_id'] ?? '')->first() : null;
            if (! $payment) {
                return;
            }
            // A failed attempt leaves the order open for retry, so only captures are final.
            $event === 'payment.failed'
                ? $this->markFailed($payment, $remote['error_description'] ?? 'Payment failed')
                : $this->applyRemote($payment, $remote);

            return;
        }

        if (str_starts_with($event, 'refund.')) {
            $remote = $data['payload']['refund']['entity'] ?? null;
            if (! $remote) {
                return;
            }
            $refund = Refund::where('razorpay_refund_id', $remote['id'])->first();
            if (! $refund) {
                $payment = Payment::where('razorpay_payment_id', $remote['payment_id'] ?? '')->first();
                if (! $payment) {
                    return;
                }
                // Match a refund we started but have not saved the id for, else record a dashboard refund.
                $refund = $payment->refunds()->whereNull('razorpay_refund_id')->where('status', 'initiated')->where('amount', $remote['amount'] / 100)->first()
                    ?? $payment->refunds()->create(['amount' => $remote['amount'] / 100, 'status' => 'initiated', 'reason' => 'Created in Razorpay dashboard']);
                $refund->update(['razorpay_refund_id' => $remote['id']]);
            }
            $this->settleRefund($refund, $event === 'refund.failed' ? 'failed' : ($event === 'refund.processed' ? 'processed' : ($remote['status'] ?? 'pending')));
        }
    }
}
