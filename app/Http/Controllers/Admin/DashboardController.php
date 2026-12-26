<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PageStat;
use App\Services\Exporter;
use App\Services\Reports;
use App\Services\Stats;
use App\Support\Activity;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Stats $stats)
    {
        $finance = auth()->user()->can('payments.view');
        $hide = fn (array $items) => $finance ? $items : array_filter($items, fn ($k) => ! preg_match('/₹|revenue|donation|transaction|payment|refund/i', $k), ARRAY_FILTER_USE_KEY);

        return view('admin.dashboard', [
            'active' => $stats->active(),
            'cards' => $hide($stats->cards()),
            'charts' => $hide($stats->charts()),
            'recent' => auth()->user()->can('bookings.view') ? Booking::where('status', '!=', 'pending_payment')->latest()->limit(8)->get() : collect(),
        ]);
    }

    public function analytics(Stats $stats)
    {
        $since = now()->subDays(29)->toDateString();
        $top = fn (string $column) => PageStat::where('date', '>=', $since)->selectRaw("$column k, SUM(views) v")->groupBy('k')->orderByDesc('v')->limit(15)->pluck('v', 'k')->map(fn ($v) => (float) $v)->all();

        return view('admin.analytics', [
            'active' => $stats->active(),
            'views' => (int) PageStat::where('date', '>=', $since)->sum('views'),
            'visitors' => (int) PageStat::where('date', '>=', $since)->sum('visitors'),
            'charts' => ['Popular pages' => $top('path'), 'Traffic sources' => $top('source'), 'Device types' => $top('device')],
        ]);
    }

    public function reports()
    {
        $finance = auth()->user()->can('payments.view');

        return view('admin.reports', ['reports' => array_filter(Reports::LIST, fn ($r) => $finance || ! $r[1])]);
    }

    public function report(Request $request, string $report, Reports $reports, Exporter $exporter)
    {
        abort_unless(isset(Reports::LIST[$report]), 404);
        abort_if(Reports::LIST[$report][1] && ! auth()->user()->can('payments.view'), 403);
        $data = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'format' => 'nullable|in:csv,xlsx,pdf']);

        [$headings, $query] = $reports->build($report, $data['from'] ?? null, $data['to'] ?? null);

        if (empty($data['format'])) {
            return view('admin.report', ['key' => $report, 'title' => Reports::LIST[$report][0], 'headings' => $headings, 'rows' => $query->paginate(50)->withQueryString()]);
        }

        Activity::log('export', 'Downloaded report: '.Reports::LIST[$report][0]);
        $rows = (function () use ($query) {
            foreach ($query->cursor() as $row) {
                yield array_values((array) $row);
            }
        })();

        return $exporter->download($report, $data['format'], $headings, $rows);
    }
}
