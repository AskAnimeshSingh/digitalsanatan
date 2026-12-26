<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Donation;
use App\Models\Enquiry;
use App\Models\KumbhRegistration;
use App\Models\PageStat;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Every number here comes from database records. */
class Stats
{
    public const PAID = ['paid', 'partially_refunded', 'refunded'];

    public function active(): int
    {
        $bucket = Cache::get('active_visitors', []);

        return count(array_filter($bucket, fn ($t) => $t > now()->subMinutes(5)->timestamp));
    }

    public function cards(): array
    {
        return Cache::remember('dashboard.cards', 60, function () {
            // Net of processed refunds.
            $net = fn (string $category) => (float) Payment::where('category', $category)->whereIn('status', self::PAID)->sum('amount')
                - (float) Refund::where('status', 'processed')->whereHas('payment', fn ($q) => $q->where('category', $category))->sum('amount');

            return [
                'Total page views' => number_format((int) PageStat::sum('views')),
                'Registered devotees' => number_format(User::where('is_staff', false)->count()),
                'Total bookings' => number_format(Booking::where('status', '!=', 'pending_payment')->count()),
                'Pending bookings' => number_format(Booking::whereIn('status', ['payment_successful', 'confirmed', 'assigned', 'scheduled', 'in_progress'])->count()),
                'Completed bookings' => number_format(Booking::whereIn('status', ['completed', 'video_uploaded', 'prasad_dispatched'])->count()),
                'Total donations' => money($net('donation')),
                'Puja revenue' => money($net('puja')),
                'Chadhava revenue' => money($net('chadhava')),
                'Kumbh seva revenue' => money($net('kumbh')),
                'Pending payments' => number_format(Payment::where('status', 'created')->count()),
                'Successful transactions' => number_format(Payment::whereIn('status', self::PAID)->count()),
                'Failed transactions' => number_format(Payment::where('status', 'failed')->count()),
                'Refunded' => money(Refund::where('status', 'processed')->sum('amount')),
                'Kumbh registrations' => number_format(KumbhRegistration::count()),
                'Volunteer applications' => number_format(Enquiry::where('type', 'volunteer')->count()),
                'New enquiries' => number_format(Enquiry::where('status', 'new')->count()),
            ];
        });
    }

    /** date => value for the last N days (zero filled). */
    private function daily(int $days, $rows): array
    {
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $out[$d->format('d M')] = (float) ($rows[$d->toDateString()] ?? 0);
        }

        return $out;
    }

    private function monthly($query, string $dateColumn, string $sum): array
    {
        $rows = $query->where($dateColumn, '>=', now()->startOfMonth()->subMonths(11))
            ->selectRaw("DATE_FORMAT($dateColumn, '%Y-%m') k, SUM($sum) v")->groupBy('k')->pluck('v', 'k');
        $out = [];
        for ($i = 11; $i >= 0; $i--) {
            $d = now()->startOfMonth()->subMonths($i);
            $out[$d->format('M y')] = (float) ($rows[$d->format('Y-m')] ?? 0);
        }

        return $out;
    }

    public function charts(): array
    {
        return Cache::remember('dashboard.charts', 300, fn () => [
            'Daily visitors (14 days)' => $this->daily(14, PageStat::where('date', '>=', now()->subDays(13)->toDateString())->selectRaw('date, SUM(visitors) v')->groupBy('date')->pluck('v', 'date')),
            'Monthly visitors' => $this->monthly(DB::table('page_stats'), 'date', 'visitors'),
            'Booking trend (14 days)' => $this->daily(14, Booking::where('status', '!=', 'pending_payment')->where('created_at', '>=', now()->subDays(13)->startOfDay())->selectRaw('DATE(created_at) d, COUNT(*) v')->groupBy('d')->pluck('v', 'd')),
            'Monthly donations (₹)' => $this->monthly(Donation::where('status', 'paid'), 'paid_at', 'amount'),
            'Revenue breakdown (₹)' => Payment::whereIn('status', self::PAID)->selectRaw('category, SUM(amount) v')->groupBy('category')->pluck('v', 'category')->map(fn ($v) => (float) $v)->all(),
            'Campaign performance (₹)' => Donation::where('donations.status', 'paid')->leftJoin('donation_campaigns as c', 'c.id', '=', 'donations.donation_campaign_id')
                ->selectRaw("COALESCE(c.title, 'General') k, SUM(amount) v")->groupBy('k')->orderByDesc('v')->limit(8)->pluck('v', 'k')->map(fn ($v) => (float) $v)->all(),
            'Payment gateway status' => Payment::selectRaw('status, COUNT(*) v')->groupBy('status')->pluck('v', 'status')->map(fn ($v) => (float) $v)->all(),
        ]);
    }
}
