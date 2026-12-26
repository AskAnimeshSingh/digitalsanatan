<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Donation;
use App\Models\KumbhRegistration;
use App\Models\Payment;
use App\Models\Receipt;
use App\Support\Reference;
use Mpdf\Mpdf;

class ReceiptService
{
    /** One receipt per payment (also enforced by a unique index). */
    public function issue(Payment $payment): Receipt
    {
        if ($existing = Receipt::where('payment_id', $payment->id)->first()) {
            return $existing;
        }

        $year = (int) now()->format('Y') - (now()->month < 4 ? 1 : 0);
        $fy = $year.'-'.substr((string) ($year + 1), 2);
        $prefix = $payment->category === 'donation' ? 'DON' : 'RCT';
        $number = sprintf('%s/%s/%s/%06d', setting('receipt.prefix', 'SMF'), $prefix, $fy, Reference::next("receipt.{$prefix}.{$fy}"));

        return Receipt::create(['payment_id' => $payment->id, 'number' => $number, 'data' => $this->snapshot($payment)]);
    }

    /** Frozen copy of everything printed, so later edits never alter an issued receipt. */
    public function snapshot(Payment $payment): array
    {
        $p = $payment->payable;

        return [
            'name' => $p->name,
            'mobile' => $p->mobile,
            'email' => $p->email,
            'address' => $p->address ?? null,
            'pan' => $p instanceof Donation && $p->pan ? substr($p->pan, 0, 2).'XXXXXX'.substr($p->pan, -2) : null,
            'category' => $p instanceof Donation ? 'Donation: '.($p->campaign->title ?? 'General Donation')
                : match (true) {
                    $p instanceof Booking => $p->service_title.' ('.$p->package_name.')',
                    $p instanceof KumbhRegistration => 'Ardh Kumbh protocol assistance, '.$p->visitors.' person(s)',
                    default => 'Event: '.$p->event->title,
                },
            'reference' => $p->reference,
            'is_donation' => $p instanceof Donation,
            'addons' => $p instanceof Booking ? $p->addonSummary() : null,
            'tax_rate' => $p instanceof Booking ? (float) $p->tax_rate : 0,
            'tax_amount' => $p instanceof Booking ? (float) $p->tax_amount : 0,
            'gstin' => $p instanceof Booking && (float) $p->tax_amount ? setting('gst.number') : null,
        ];
    }

    public function pdf(Receipt $receipt): string
    {
        $mpdf = $this->mpdf();
        $mpdf->WriteHTML(view('pdf.receipt', ['receipt' => $receipt, 'payment' => $receipt->payment])->render());

        return $mpdf->Output('', 'S');
    }

    public function mpdf(string $format = 'A4'): Mpdf
    {
        $tmp = storage_path('framework/cache/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        // autoScriptToLang + FreeSerif renders Devanagari correctly.
        return new Mpdf(['tempDir' => $tmp, 'format' => $format, 'default_font' => 'freeserif', 'autoScriptToLang' => true, 'autoLangToFont' => true,
            'margin_left' => 12, 'margin_right' => 12, 'margin_top' => 12, 'margin_bottom' => 12]);
    }
}
