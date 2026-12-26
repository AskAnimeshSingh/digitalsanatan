<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Receipt;
use App\Services\PaymentService;
use App\Services\Razorpay;
use App\Services\ReceiptService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentController extends Controller
{
    /** Owner, the browser that created it, or a signed link from our email. */
    private function authorizePayment(Request $request, Payment $payment): void
    {
        $user = $request->user();
        $allowed = ($user && $payment->user_id === $user->id)
            || in_array($payment->public_id, (array) $request->session()->get('payments', []), true)
            || $request->hasValidSignature();
        abort_unless($allowed, 403, 'Please log in to view this transaction.');

        if ($request->hasValidSignature()) {
            $request->session()->push('payments', $payment->public_id);
        }
    }

    public function checkout(Request $request, Payment $payment, PaymentService $service, Razorpay $razorpay)
    {
        $this->authorizePayment($request, $payment);
        if (in_array($payment->status, ['paid', 'refunded', 'partially_refunded'], true)) {
            return redirect()->route('payment.status', $payment);
        }
        // A booking that lost its held seat must not be paid for.
        $payable = $payment->payable;
        if ($payable instanceof Booking && ($payable->status !== 'pending_payment' || $payable->created_at->lt(now()->subDay()))) {
            return redirect()->route('payment.status', $payment);
        }
        if ($payment->status === 'failed') {
            $payment->update(['status' => 'created']);
        }
        $payment = $service->ensureOrder($payment);

        return view('site.payment.checkout', ['payment' => $payment, 'payable' => $payable, 'keyId' => $razorpay->keyId(), 'ready' => $razorpay->configured() && $payment->razorpay_order_id]);
    }

    public function verify(Request $request, Payment $payment, PaymentService $service)
    {
        $this->authorizePayment($request, $payment);
        $data = $request->validate([
            'razorpay_order_id' => 'required|string|max:100',
            'razorpay_payment_id' => 'required|string|max:100',
            'razorpay_signature' => 'required|string|max:200',
        ]);
        try {
            $service->verifyCheckout($payment, $data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);
        } catch (ValidationException $e) {
            return redirect()->route('payment.status', $payment)->withErrors($e->errors());
        }

        return redirect()->route('payment.status', $payment);
    }

    public function status(Request $request, Payment $payment, PaymentService $service)
    {
        $this->authorizePayment($request, $payment);
        if ($payment->status === 'created' && $payment->updated_at->lt(now()->subSeconds(20))) {
            try {
                $payment = $service->sync($payment);
                $payment->touch();
            } catch (Throwable $e) {
                report($e);
            }
        }

        return view('site.payment.status', ['payment' => $payment->load('receipt', 'refunds'), 'payable' => $payment->payable]);
    }

    public function receipt(Request $request, Payment $payment, ReceiptService $receipts)
    {
        $user = $request->user();
        if (! ($user?->is_staff && $user->can('payments.view'))) {
            $this->authorizePayment($request, $payment);
        }
        $receipt = Receipt::with('payment')->where('payment_id', $payment->id)->firstOrFail();

        return response($receipts->pdf($receipt), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.str_replace('/', '-', $receipt->number).'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function webhook(Request $request, Razorpay $razorpay, PaymentService $service)
    {
        $raw = $request->getContent();
        if (! $razorpay->validWebhookSignature($raw, (string) $request->header('X-Razorpay-Signature'))) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }
        $data = json_decode($raw, true);
        if (! is_array($data) || empty($data['event'])) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: hash('sha256', $raw));
        try {
            $log = PaymentWebhook::firstOrCreate(['event_id' => $eventId], ['event' => $data['event'], 'payload' => $data]);
        } catch (UniqueConstraintViolationException) {
            $log = PaymentWebhook::where('event_id', $eventId)->firstOrFail();
        }
        if ($log->processed_at) {
            return response()->json(['message' => 'Already processed']);
        }

        try {
            $service->handleWebhook($data);
            $log->update(['processed_at' => now(), 'error' => null]);
        } catch (ValidationException $e) {
            $log->update(['processed_at' => now(), 'error' => mb_substr($e->getMessage(), 0, 500)]);
        } catch (Throwable $e) {
            report($e);
            $log->update(['error' => mb_substr($e->getMessage(), 0, 500)]);

            return response()->json(['message' => 'Retry later'], 500); // Razorpay retries
        }

        return response()->json(['message' => 'OK']);
    }
}
