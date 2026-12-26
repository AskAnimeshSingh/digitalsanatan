<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\KumbhRegistration;
use App\Models\NewsletterSubscriber;
use App\Services\Notifier;
use App\Services\PaymentService;
use App\Support\Reference;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnquiryController extends Controller
{
    public const FORMS = [
        'contact' => ['title' => 'Contact Us', 'intro' => 'Send us your question and our team will get back to you.', 'extra' => []],
        'volunteer' => ['title' => 'Volunteer Registration', 'intro' => 'Join our seva. Tell us how you would like to help.', 'extra' => ['city' => 'City', 'skills' => 'Skills / areas of interest', 'availability' => 'Availability']],
        'priest' => ['title' => 'Priest Registration', 'intro' => 'Purohits and acharyas can register to serve with the foundation.', 'extra' => ['city' => 'City', 'experience' => 'Years of experience', 'specialization' => 'Specialisation']],
        'donor' => ['title' => 'Become a Donor', 'intro' => 'Leave your details and we will share ongoing seva projects.', 'extra' => ['city' => 'City', 'interest' => 'Area of interest']],
        'callback' => ['title' => 'Request a Callback', 'intro' => 'We will call you back.', 'extra' => ['preferred_time' => 'Preferred time']],
        'yatra' => ['title' => 'Tirth Yatra Enquiry', 'intro' => 'Ask about a pilgrimage or a group booking.', 'extra' => ['destination' => 'Destination', 'travellers' => 'Number of travellers', 'travel_date' => 'Travel date']],
    ];

    private function type(Request $request): string
    {
        $type = $request->route('type');
        abort_unless(isset(self::FORMS[$type]), 404);

        return $type;
    }

    public function form(Request $request)
    {
        $type = $this->type($request);

        return view('site.enquiry', ['type' => $type, 'form' => self::FORMS[$type]]);
    }

    public function submit(Request $request, Notifier $notifier)
    {
        $type = $this->type($request);
        if ($request->filled('website')) { // honeypot
            return back()->with('status', 'Thank you.');
        }
        $data = $request->validate([
            'name' => 'required|string|max:120', 'mobile' => BookingController::MOBILE, 'email' => 'nullable|email|max:190',
            'subject' => 'nullable|string|max:190', 'message' => 'nullable|string|max:3000', 'meta' => 'nullable|array',
        ]);
        $meta = collect($data['meta'] ?? [])->only(array_keys(self::FORMS[$type]['extra']))->map(fn ($v) => mb_substr((string) $v, 0, 300))->filter()->all();

        $enquiry = Enquiry::create([...$data, 'meta' => $meta ?: null, 'type' => $type, 'reference' => Reference::make('EQ'), 'user_id' => $request->user()?->id]);
        $notifier->send('enquiry_received', ['name' => $enquiry->name, 'reference' => $enquiry->reference], $enquiry->email, $enquiry->mobile);
        $notifier->send('admin_alert', ['message' => "New {$type} enquiry {$enquiry->reference} from {$enquiry->name}"], setting('mail.admin_address'));

        return back()->with('status', 'Thank you. Your reference number is '.$enquiry->reference);
    }

    public function kumbhForm()
    {
        return view('site.kumbh.register');
    }

    public function kumbhRegister(Request $request, Notifier $notifier, PaymentService $payments)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'mobile' => BookingController::MOBILE, 'email' => 'nullable|email|max:190',
            'city' => 'required|string|max:100', 'state' => 'required|string|max:100', 'country' => 'required|string|max:100',
            'visitors' => 'required|integer|min:1|max:500', 'visit_date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'special_assistance' => 'nullable|string|max:500', 'notes' => 'nullable|string|max:2000',
            'arrival_mode' => ['nullable', Rule::in(array_keys(KumbhRegistration::ARRIVAL_MODES))], 'arrival_point' => 'nullable|string|max:150',
            'senior_citizens' => 'nullable|integer|min:0|lte:visitors', 'language' => ['nullable', Rule::in(KumbhRegistration::LANGUAGES)],
        ]);
        $data['senior_citizens'] ??= 0;
        // The charge always comes from admin settings, never from the browser.
        $amount = $request->boolean('needs_protocol') ? self::protocolFee() * (int) $data['visitors'] : 0;
        $registration = KumbhRegistration::create([
            ...$data,
            'amount' => $amount,
            'needs_accommodation' => $request->boolean('needs_accommodation'),
            'needs_travel' => $request->boolean('needs_travel'),
            'needs_protocol' => $request->boolean('needs_protocol'),
            'needs_wheelchair' => $request->boolean('needs_wheelchair'),
            'reference' => Reference::make('AKR'),
            'user_id' => $request->user()?->id,
        ]);
        $notifier->send('kumbh_registered', ['name' => $registration->name, 'reference' => $registration->reference], $registration->email, $registration->mobile, $request->user());

        if ($amount > 0) {
            $payment = $payments->createFor($registration, 'kumbh');
            $request->session()->push('payments', $payment->public_id);

            return redirect()->route('payment.checkout', $payment);
        }

        return back()->with('status', 'Registration successful. Your Registration ID is '.$registration->reference.'. Keep it to track your request.');
    }

    public function kumbhTrackForm()
    {
        return view('site.kumbh.track', ['registration' => null]);
    }

    /** Both the ID and the mobile number must match, so an ID alone reveals nothing. */
    public function kumbhTrack(Request $request)
    {
        $data = $request->validate(['reference' => 'required|string|max:30', 'mobile' => BookingController::MOBILE]);
        $registration = KumbhRegistration::with('payments')->where('reference', strtoupper(trim($data['reference'])))->where('mobile', $data['mobile'])->first();
        if (! $registration) {
            return back()->withInput()->withErrors(['reference' => 'No request matches that Registration ID and mobile number.']);
        }

        return view('site.kumbh.track', ['registration' => $registration]);
    }

    /** Per person protocol charge; zero when charging is switched off. */
    public static function protocolFee(): int
    {
        return setting('protocol.charge_enabled') === '1' ? max(0, (int) setting('protocol.fee', 0)) : 0;
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190']);
        NewsletterSubscriber::firstOrCreate(['email' => strtolower($data['email'])]);

        return back()->with('status', 'Subscribed. Jai Shri Ram!');
    }
}
