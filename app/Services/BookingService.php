<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceSlot;
use App\Models\User;
use App\Support\Reference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** Unpaid bookings hold a seat for this long. */
    public const HOLD_MINUTES = 20;

    public function __construct(private Notifier $notifier) {}

    /** GST is added only when it is switched on and a GSTIN is on record. */
    public static function gstRate(): float
    {
        return setting('gst.enabled') === '1' && filled(setting('gst.number')) ? max(0, (float) setting('gst.rate')) : 0.0;
    }

    public function earliestDate(Service $service): CarbonImmutable
    {
        $date = CarbonImmutable::today()->addDays($service->advance_days);

        return $service->available_from && $service->available_from->greaterThan($date) ? CarbonImmutable::parse($service->available_from) : $date;
    }

    public function create(Service $service, array $data, ?User $user): Booking
    {
        return DB::transaction(function () use ($service, $data, $user) {
            // Serialises concurrent bookings of the same service so limits cannot be oversold.
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $package = $service->activePackages()->find($data['service_package_id']);
            if (! $service->is_active || ! $package) {
                $this->fail('service_package_id', 'This package is no longer available.');
            }

            $quantity = $service->allows_quantity ? max(1, (int) ($data['quantity'] ?? 1)) : 1;
            $date = null;
            $slot = null;

            if ($service->requires_date) {
                $date = CarbonImmutable::parse($data['booking_date'] ?? $this->fail('booking_date', 'Please choose a date.'))->startOfDay();
                if ($date->lessThan($this->earliestDate($service))) {
                    $this->fail('booking_date', 'Earliest available date is '.$this->earliestDate($service)->format('d M Y').'.');
                }
                if ($service->available_until && $date->greaterThan($service->available_until)) {
                    $this->fail('booking_date', 'Bookings are open only till '.$service->available_until->format('d M Y').'.');
                }
                if ($service->daily_limit && $this->booked($service->id, $date) + $quantity > $service->daily_limit) {
                    $this->fail('booking_date', 'This date is fully booked. Please choose another date.');
                }
            }

            if ($service->requires_slot) {
                $slot = ServiceSlot::where('service_id', $service->id)->where('is_active', true)->find($data['service_slot_id'] ?? 0);
                if (! $slot || ($slot->date && $date && ! $slot->date->isSameDay($date))) {
                    $this->fail('service_slot_id', 'Please choose a valid time slot.');
                }
                if ($date && $this->booked($service->id, $date, $slot->id) + $quantity > $slot->capacity) {
                    $this->fail('service_slot_id', 'This time slot is full.');
                }
            }

            $members = collect($data['family_members'] ?? [])->filter(fn ($m) => filled($m['name'] ?? null))
                ->map(fn ($m) => ['name' => trim($m['name']), 'gotra' => $m['gotra'] ?? null, 'gender' => $m['gender'] ?? null])->values()->all();
            if (count($members) > max(0, $package->max_members - 1)) {
                $this->fail('family_members', 'This package allows '.$package->max_members.' devotee(s) in total.');
            }

            // Add-on prices are read from the database, never from the form.
            $addonIds = array_unique((array) ($data['addons'] ?? []));
            $addons = $addonIds ? $service->activeAddons()->whereIn('id', $addonIds)->get() : collect();
            if ($addons->count() !== count($addonIds)) {
                $this->fail('addons', 'One of the extra offerings is no longer available.');
            }
            $subtotal = round($package->price * $quantity + $addons->sum('price'), 2);
            $taxRate = self::gstRate();
            $taxAmount = round($subtotal * $taxRate / 100, 2);

            $booking = Booking::create([
                'reference' => Reference::make(['puja' => 'PJ', 'chadhava' => 'CH', 'kumbh' => 'AK'][$service->type] ?? 'BK'),
                'type' => $service->type,
                'user_id' => $user?->id,
                'service_id' => $service->id,
                'service_package_id' => $package->id,
                'service_slot_id' => $slot?->id,
                'temple_id' => $service->temple_id,
                'booking_date' => $date?->toDateString(),
                'service_title' => $service->title,
                'package_name' => $package->name,
                'unit_price' => $package->price,
                'quantity' => $quantity,
                'addons' => $addons->map(fn ($a) => ['name' => $a->name, 'price' => (float) $a->price])->values()->all() ?: null,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'amount' => round($subtotal + $taxAmount, 2),
                'family_members' => $members ?: null,
                ...collect($data)->only(['name', 'mobile', 'whatsapp', 'gender', 'email', 'gotra', 'rashi', 'nakshatra', 'dob', 'address', 'sankalp', 'instructions'])->all(),
            ]);
            $booking->histories()->create(['status' => 'pending_payment', 'note' => 'Booking created', 'user_id' => $user?->id]);

            return $booking;
        });
    }

    private function booked(int $serviceId, CarbonImmutable $date, ?int $slotId = null): int
    {
        return (int) Booking::where('service_id', $serviceId)->whereDate('booking_date', $date)
            ->when($slotId, fn ($q) => $q->where('service_slot_id', $slotId))
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->where(fn ($q) => $q->where('status', '!=', 'pending_payment')->orWhere('created_at', '>', now()->subMinutes(self::HOLD_MINUTES)))
            ->sum('quantity');
    }

    public function setStatus(Booking $booking, string $status, ?string $note = null, ?int $userId = null, bool $notify = true): void
    {
        if ($booking->status === $status && ! $note) {
            return;
        }
        $booking->update(['status' => $status]);
        $booking->histories()->create(['status' => $status, 'note' => $note, 'user_id' => $userId]);

        $key = ['scheduled' => 'puja_scheduled', 'completed' => 'service_completed', 'video_uploaded' => 'video_uploaded', 'prasad_dispatched' => 'prasad_dispatched'][$status] ?? 'booking_status';
        if ($notify) {
            DB::afterCommit(fn () => $this->notifier->send($key, [
                'name' => $booking->name, 'reference' => $booking->reference, 'service' => $booking->service_title,
                'status' => $booking->statusLabel(), 'date' => $booking->booking_date?->format('d M Y') ?? '',
                'courier' => $booking->courier, 'tracking' => $booking->tracking_number,
            ], $booking->email, $booking->mobile, $booking->user));
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
