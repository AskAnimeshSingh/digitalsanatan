<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Priest;
use App\Models\Service;
use App\Services\BookingService;
use App\Services\Exporter;
use App\Services\MediaService;
use App\Support\Activity;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    private function filtered(Request $request)
    {
        return Booking::query()
            ->when($request->query('q'), function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('name', 'like', $like)->orWhere('mobile', 'like', $like)->orWhere('service_title', 'like', $like));
            })
            ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when(strtotime((string) $request->query('date')), fn ($q) => $q->whereDate('booking_date', $request->query('date')))
            ->latest('id');
    }

    public function index(Request $request)
    {
        return view('admin.bookings.index', ['bookings' => $this->filtered($request)->paginate(20)->withQueryString(), 'types' => Service::TYPES]);
    }

    public function export(Request $request, Exporter $exporter)
    {
        Activity::log('export', 'Exported bookings');
        $rows = (function () use ($request) {
            foreach ($this->filtered($request)->lazy(500) as $b) {
                yield [$b->reference, $b->type, $b->service_title, $b->package_name, $b->name, $b->mobile, $b->email, $b->gotra, $b->booking_date?->format('Y-m-d'), $b->quantity, $b->amount, $b->statusLabel(), $b->created_at->format('Y-m-d H:i')];
            }
        })();

        return $exporter->download('bookings', $request->query('format', 'csv'), ['Reference', 'Type', 'Service', 'Package', 'Name', 'Mobile', 'Email', 'Gotra', 'Date', 'Qty', 'Amount', 'Status', 'Created'], $rows);
    }

    public function show(Booking $booking)
    {
        return view('admin.bookings.show', [
            'booking' => $booking->load(['histories.user', 'media', 'priest', 'temple', 'slot', 'payments']),
            'priests' => Priest::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, Booking $booking, BookingService $bookings, MediaService $media)
    {
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(Booking::STATUSES)),
            'note' => 'nullable|string|max:500',
            'priest_id' => 'nullable|exists:priests,id',
            'courier' => 'nullable|string|max:100',
            'tracking_number' => 'nullable|string|max:100',
            'admin_notes' => 'nullable|string|max:5000',
            'notify' => 'nullable|boolean',
            'photos' => 'nullable|array|max:10',
            'photos.*' => 'file|mimes:jpg,jpeg,png,webp|max:10240',
            'video' => 'nullable|file|mimes:mp4,webm|max:204800',
            'video_url' => ['nullable', 'url:https', 'max:500'],
        ]);

        // Money driven states are set by the payment system only.
        $locked = ['pending_payment', 'payment_successful', 'refund_initiated', 'refunded'];
        if ($data['status'] !== $booking->status && in_array($data['status'], $locked, true)) {
            return back()->withErrors(['status' => 'This status is set automatically by payments and refunds.']);
        }
        if ($booking->status === 'pending_payment' && ! in_array($data['status'], ['pending_payment', 'cancelled'], true)) {
            return back()->withErrors(['status' => 'Payment is not verified yet. Only cancellation is allowed.']);
        }

        foreach ((array) $request->file('photos') as $photo) {
            $booking->media()->create(['type' => 'photo', 'path' => $media->image($photo, 'completion')]);
        }
        if ($request->hasFile('video')) {
            $booking->media()->create(['type' => 'video', 'path' => $media->file($request->file('video'), 'completion')]);
        }
        if (! empty($data['video_url'])) {
            $booking->media()->create(['type' => 'link', 'path' => $data['video_url']]);
        }

        $booking->update(collect($data)->only(['priest_id', 'courier', 'tracking_number', 'admin_notes'])->all());
        if ($data['status'] !== $booking->status || ! empty($data['note'])) {
            $bookings->setStatus($booking, $data['status'], $data['note'] ?? null, auth()->id(), $request->boolean('notify'));
        }
        Activity::log('updated', "Booking {$booking->reference} updated", $booking);

        return back()->with('status', 'Booking updated.');
    }
}
