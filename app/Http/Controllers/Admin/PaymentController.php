<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendMessage;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\PaymentService;
use App\Services\ReceiptService;
use App\Services\Stats;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Throwable;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['payable', 'receipt'])
            ->when($request->query('q'), function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('public_id', 'like', $like)->orWhere('razorpay_order_id', 'like', $like)->orWhere('razorpay_payment_id', 'like', $like));
            })
            ->when($request->query('category'), fn ($q, $v) => $q->where('category', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when(strtotime((string) $request->query('from')), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when(strtotime((string) $request->query('to')), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')));

        $totals = (clone $query)->whereIn('status', Stats::PAID)->selectRaw('category, SUM(amount) total')->groupBy('category')->pluck('total', 'category');

        return view('admin.payments.index', ['payments' => $query->latest('id')->paginate(25)->withQueryString(), 'totals' => $totals]);
    }

    public function show(Payment $payment)
    {
        return view('admin.payments.show', ['payment' => $payment->load(['payable', 'receipt', 'refunds'])]);
    }

    public function refund(Request $request, Payment $payment, PaymentService $service)
    {
        $data = $request->validate(['amount' => 'required|numeric|min:1', 'reason' => 'required|string|max:500', 'password' => 'required|string']);
        // Sensitive action: confirm with the admin's own password.
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Password is incorrect.']);
        }
        $service->refund($payment, (float) $data['amount'], $data['reason'], auth()->id());
        Activity::log('refund', 'Refund of '.money($data['amount'])." on {$payment->public_id}", $payment);

        return back()->with('status', 'Refund initiated.');
    }

    public function sync(Payment $payment, PaymentService $service)
    {
        try {
            $payment = $service->sync($payment);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['sync' => 'Could not reach Razorpay: '.$e->getMessage()]);
        }
        Activity::log('sync', "Checked {$payment->public_id} with Razorpay", $payment);

        return back()->with('status', 'Status from Razorpay: '.$payment->status);
    }

    public function reconcile(Request $request, Payment $payment)
    {
        $data = $request->validate(['settlement_id' => 'required|string|max:100']);
        $payment->update(['settlement_id' => $data['settlement_id'], 'reconciled_at' => now()]);
        Activity::log('reconcile', "Marked {$payment->public_id} reconciled", $payment);

        return back()->with('status', 'Settlement recorded.');
    }

    public function reissue(Request $request, Receipt $receipt, ReceiptService $receipts)
    {
        $data = $request->validate(['action' => 'required|in:correct,cancel,email', 'reason' => 'required_unless:action,email|nullable|string|max:500']);
        $payment = $receipt->payment;

        if ($data['action'] === 'cancel') {
            $receipt->update(['status' => 'cancelled', 'cancel_reason' => $data['reason']]);
        } elseif ($data['action'] === 'correct') {
            $before = $receipt->data;
            $receipt->update(['data' => $receipts->snapshot($payment), 'status' => 'issued', 'cancel_reason' => null]);
            Activity::log('receipt', "Corrected {$receipt->number}: {$data['reason']}", $receipt, ['before' => $before, 'after' => $receipt->data]);
        } else {
            $to = $payment->payable->email;
            if (! $to) {
                return back()->withErrors(['action' => 'No email address on this record.']);
            }
            SendMessage::dispatch('email', $to, 'receipt', 'Your receipt '.$receipt->number, 'Please find your receipt attached.', URL::signedRoute('payment.status', $payment->public_id), $receipt->id);
        }
        Activity::log('receipt', ucfirst($data['action'])." receipt {$receipt->number}", $receipt);

        return back()->with('status', 'Done.');
    }
}
