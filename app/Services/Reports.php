<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Reports
{
    /** key => [title, needs finance permission] */
    public const LIST = [
        'donations-daily' => ['Daily donations', true],
        'donations-monthly' => ['Monthly donations', true],
        'donations-yearly' => ['Yearly donations', true],
        'donations-campaign' => ['Campaign-wise donations', true],
        'bookings-temple' => ['Temple-wise bookings', false],
        'bookings-service' => ['Puja / Chadhava / Seva-wise bookings', false],
        'bookings-pending' => ['Pending orders', false],
        'bookings-completed' => ['Completed services', false],
        'kumbh-registrations' => ['Ardh Kumbh registrations', false],
        'kumbh-location' => ['Kumbh visitors by location', false],
        'kumbh-demand' => ['Kumbh date-wise demand', false],
        'transactions' => ['Payment transactions', true],
        'failed-payments' => ['Failed payments', true],
        'refunds' => ['Refunds', true],
        'revenue' => ['Revenue by classification', true],
        'users' => ['User registrations', false],
        'volunteers' => ['Volunteer applications', false],
        'analytics' => ['Website analytics', false],
    ];

    /** @return array{0: array, 1: Builder} */
    public function build(string $key, ?string $from, ?string $to): array
    {
        $range = function ($q, string $column) use ($from, $to) {
            if ($from) {
                $q->where($column, '>=', $from.' 00:00:00');
            }
            if ($to) {
                $q->where($column, '<=', $to.' 23:59:59');
            }

            return $q;
        };
        $donations = fn (string $group) => $range(DB::table('donations')->where('status', 'paid'), 'paid_at')
            ->selectRaw("$group period, COUNT(*) total, SUM(amount) amount")->groupBy('period')->orderByDesc('period');
        $bookings = fn () => $range(DB::table('bookings')->whereNull('bookings.deleted_at'), 'bookings.created_at');
        $list = fn () => $bookings()->select('reference', 'service_title', 'package_name', 'name', 'mobile', 'booking_date', 'amount', 'status')->orderByDesc('bookings.id');
        $payments = fn () => $range(DB::table('payments'), 'created_at')
            ->select('created_at', 'public_id', 'category', 'amount', 'method', 'status', 'razorpay_order_id', 'razorpay_payment_id', 'fee', 'tax', 'settlement_id', 'error')->orderByDesc('id');
        $paymentHeads = ['Date', 'Transaction', 'Category', 'Amount', 'Method', 'Status', 'Order ID', 'Payment ID', 'Gateway fee', 'Tax', 'Settlement', 'Error'];
        $listHeads = ['Reference', 'Service', 'Package', 'Name', 'Mobile', 'Date', 'Amount', 'Status'];

        return match ($key) {
            'donations-daily' => [['Day', 'Donations', 'Amount'], $donations('DATE(paid_at)')],
            'donations-monthly' => [['Month', 'Donations', 'Amount'], $donations("DATE_FORMAT(paid_at, '%Y-%m')")],
            'donations-yearly' => [['Year', 'Donations', 'Amount'], $donations('YEAR(paid_at)')],
            'donations-campaign' => [['Campaign', 'Donations', 'Amount'], $range(DB::table('donations')->where('status', 'paid'), 'paid_at')
                ->leftJoin('donation_campaigns as c', 'c.id', '=', 'donations.donation_campaign_id')
                ->selectRaw("COALESCE(c.title, 'General Donation') campaign, COUNT(*) total, SUM(amount) amount")->groupBy('campaign')->orderByDesc('amount')],
            'bookings-temple' => [['Temple', 'Bookings', 'Amount'], $bookings()->whereNotIn('status', ['pending_payment', 'cancelled'])
                ->leftJoin('temples as t', 't.id', '=', 'bookings.temple_id')->selectRaw("COALESCE(t.name, 'Not linked') temple, COUNT(*) total, SUM(amount) amount")->groupBy('temple')->orderByDesc('total')],
            'bookings-service' => [['Type', 'Service', 'Bookings', 'Amount'], $bookings()->whereNotIn('status', ['pending_payment', 'cancelled'])
                ->selectRaw('type, service_title, COUNT(*) total, SUM(amount) amount')->groupBy('type', 'service_title')->orderByDesc('total')],
            'bookings-pending' => [$listHeads, $list()->whereIn('status', ['pending_payment', 'payment_successful', 'confirmed', 'assigned', 'scheduled', 'in_progress'])],
            'bookings-completed' => [$listHeads, $list()->whereIn('status', ['completed', 'video_uploaded', 'prasad_dispatched'])],
            'kumbh-registrations' => [['Reg. ID', 'Name', 'Mobile', 'City', 'State', 'Visitors', 'Visit date', 'Status'], $range(DB::table('kumbh_registrations')->whereNull('deleted_at'), 'created_at')
                ->select('reference', 'name', 'mobile', 'city', 'state', 'visitors', 'visit_date', 'status')->orderByDesc('id')],
            'kumbh-location' => [['State', 'City', 'Registrations', 'Visitors'], $range(DB::table('kumbh_registrations')->whereNull('deleted_at'), 'created_at')
                ->selectRaw('state, city, COUNT(*) total, SUM(visitors) visitors')->groupBy('state', 'city')->orderByDesc('visitors')],
            'kumbh-demand' => [['Visit date', 'Registrations', 'Visitors'], $range(DB::table('kumbh_registrations')->whereNull('deleted_at'), 'created_at')
                ->whereNotNull('visit_date')->selectRaw('visit_date, COUNT(*) total, SUM(visitors) visitors')->groupBy('visit_date')->orderBy('visit_date')],
            'transactions' => [$paymentHeads, $payments()],
            'failed-payments' => [$paymentHeads, $payments()->where('status', 'failed')],
            'refunds' => [['Date', 'Refund ID', 'Amount', 'Status', 'Reason', 'Payment ID'], $range(DB::table('refunds'), 'refunds.created_at')
                ->join('payments as p', 'p.id', '=', 'refunds.payment_id')->select('refunds.created_at', 'refunds.razorpay_refund_id', 'refunds.amount', 'refunds.status', 'refunds.reason', 'p.razorpay_payment_id')->orderByDesc('refunds.id')],
            'revenue' => [['Classification', 'Transactions', 'Gross', 'Refunded', 'Net'], $range(DB::table('payments')->whereIn('status', Stats::PAID), 'paid_at')
                ->leftJoinSub(DB::table('refunds')->where('status', 'processed')->selectRaw('payment_id, SUM(amount) refunded')->groupBy('payment_id'), 'r', 'r.payment_id', '=', 'payments.id')
                ->selectRaw('category, COUNT(*) total, SUM(amount) gross, COALESCE(SUM(r.refunded), 0) refunded, SUM(amount) - COALESCE(SUM(r.refunded), 0) net')->groupBy('category')->orderByDesc('net')],
            'users' => [['Registered', 'Name', 'Email', 'Mobile', 'City', 'State'], $range(DB::table('users')->where('is_staff', false)->whereNull('deleted_at'), 'created_at')
                ->select('created_at', 'name', 'email', 'mobile', 'city', 'state')->orderByDesc('id')],
            'volunteers' => [['Date', 'Reference', 'Name', 'Mobile', 'Email', 'Status'], $range(DB::table('enquiries')->where('type', 'volunteer')->whereNull('deleted_at'), 'created_at')
                ->select('created_at', 'reference', 'name', 'mobile', 'email', 'status')->orderByDesc('id')],
            'analytics' => [['Date', 'Page', 'Device', 'Source', 'Views', 'Visitors'], $range(DB::table('page_stats'), 'date')
                ->select('date', 'path', 'device', 'source', 'views', 'visitors')->orderByDesc('date')->orderByDesc('views')],
        };
    }
}
