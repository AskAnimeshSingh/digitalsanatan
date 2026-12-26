<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\DonationCampaign;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Service;
use App\Services\BookingService;
use App\Services\Notifier;
use App\Services\PaymentService;
use App\Support\Reference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Everything a visitor submits that may need payment. Prices always come from the database. */
class BookingController extends Controller
{
    public const MOBILE = ['required', 'regex:/^\+?[0-9]{10,15}$/'];

    public function __construct(private PaymentService $payments) {}

    public function store(Request $request, Service $service, BookingService $bookings)
    {
        abort_unless($service->is_active, 404);
        $data = $request->validate([
            'service_package_id' => 'required|integer',
            'booking_date' => [$service->requires_date ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'service_slot_id' => [$service->requires_slot ? 'required' : 'nullable', 'integer'],
            'quantity' => 'nullable|integer|min:1|max:50',
            'name' => 'required|string|max:120',
            'mobile' => self::MOBILE,
            'email' => 'nullable|email|max:190',
            'gotra' => 'nullable|string|max:100',
            'rashi' => 'nullable|string|max:50',
            'nakshatra' => 'nullable|string|max:50',
            'dob' => 'nullable|date|before:tomorrow',
            'address' => [$service->has_prasad ? 'required' : 'nullable', 'string', 'max:1000'],
            'family_members' => 'nullable|array|max:20',
            'family_members.*.name' => 'nullable|string|max:120',
            'family_members.*.gotra' => 'nullable|string|max:100',
            'family_members.*.gender' => 'nullable|in:Male,Female,Other',
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9]{10,15}$/'],
            'gender' => 'nullable|in:Male,Female,Other',
            'addons' => 'nullable|array|max:20',
            'addons.*' => 'integer',
            'sankalp' => 'nullable|string|max:2000',
            'instructions' => 'nullable|string|max:2000',
        ], [], ['service_package_id' => 'package', 'service_slot_id' => 'time slot']);

        $booking = $bookings->create($service, $data, $request->user());

        return $this->toCheckout($request, $this->payments->createFor($booking, $service->type));
    }

    public function donate(Request $request)
    {
        $campaign = null;
        if ($request->filled('campaign_id')) {
            $campaign = DonationCampaign::open()->find($request->input('campaign_id'));
            if (! $campaign) {
                throw ValidationException::withMessages(['campaign_id' => 'This campaign has closed.']);
            }
        }
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.max(1, (float) ($campaign->min_amount ?? 1)), 'max:5000000'],
            'name' => 'required|string|max:120',
            'mobile' => self::MOBILE,
            'email' => 'nullable|email|max:190',
            'pan' => ['nullable', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'address' => 'nullable|string|max:500',
            'message' => 'nullable|string|max:500',
        ]);

        $donation = Donation::create([
            ...$data,
            'pan' => isset($data['pan']) ? strtoupper($data['pan']) : null,
            'amount' => round((float) $data['amount'], 2),
            'reference' => Reference::make('DN'),
            'donation_campaign_id' => $campaign?->id,
            'user_id' => $request->user()?->id,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);

        return $this->toCheckout($request, $this->payments->createFor($donation, 'donation'));
    }

    public function register(Request $request, Event $event, Notifier $notifier)
    {
        abort_unless($event->is_active && $event->registration_open && $event->starts_at->isFuture(), 404);
        $data = $request->validate(['name' => 'required|string|max:120', 'mobile' => self::MOBILE, 'email' => 'nullable|email|max:190', 'persons' => 'required|integer|min:1|max:10']);

        $registration = DB::transaction(function () use ($event, $data, $request) {
            $event = Event::whereKey($event->id)->lockForUpdate()->first();
            if ($event->capacity) {
                $taken = (int) $event->registrations()->where(fn ($q) => $q->where('status', 'confirmed')
                    ->orWhere(fn ($w) => $w->where('status', 'pending')->where('created_at', '>', now()->subMinutes(BookingService::HOLD_MINUTES))))->sum('persons');
                if ($taken + $data['persons'] > $event->capacity) {
                    throw ValidationException::withMessages(['persons' => 'Only '.max(0, $event->capacity - $taken).' seat(s) left.']);
                }
            }
            $amount = round((float) $event->fee * $data['persons'], 2);

            return $event->registrations()->create([...$data, 'amount' => $amount, 'status' => $amount > 0 ? 'pending' : 'confirmed',
                'reference' => Reference::make('EV'), 'user_id' => $request->user()?->id]);
        });

        if ($registration->amount > 0) {
            return $this->toCheckout($request, $this->payments->createFor($registration, 'event'));
        }
        $notifier->send('event_registered', ['name' => $registration->name, 'reference' => $registration->reference, 'service' => $event->title, 'date' => $event->starts_at->format('d M Y, h:i A')],
            $registration->email, $registration->mobile, $request->user());

        return back()->with('status', 'Registration confirmed. Your registration ID is '.$registration->reference);
    }

    private function toCheckout(Request $request, Payment $payment)
    {
        $request->session()->push('payments', $payment->public_id);

        return redirect()->route('payment.checkout', $payment->public_id);
    }
}
