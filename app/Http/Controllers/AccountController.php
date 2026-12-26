<?php

namespace App\Http\Controllers;

use App\Models as M;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Devotee dashboard. Every query is scoped through the signed in user. */
class AccountController extends Controller
{
    public const TABS = [
        'overview' => 'Dashboard', 'pujas' => 'My Puja Bookings', 'chadhava' => 'My Chadhava', 'seva' => 'My Kumbh Seva', 'donations' => 'My Donations',
        'registrations' => 'My Kumbh Registrations', 'payments' => 'Payments & Receipts', 'prasad' => 'Prasad Deliveries',
        'notifications' => 'Notifications', 'favorites' => 'Favorites', 'profile' => 'Profile',
    ];

    public function show(Request $request, string $tab = 'overview')
    {
        abort_unless(isset(self::TABS[$tab]), 404);
        $user = $request->user();
        $booked = fn () => $user->bookings()->latest('id');

        $data = match ($tab) {
            'overview' => [
                'counts' => ['Bookings' => $booked()->where('status', '!=', 'pending_payment')->count(), 'Donations' => $user->donations()->where('status', 'paid')->count(),
                    'Donated' => money($user->donations()->where('status', 'paid')->sum('amount')), 'Unread' => $user->unreadNotifications()->count()],
                'rows' => $booked()->limit(5)->get(),
            ],
            'pujas', 'chadhava', 'seva' => ['rows' => $booked()->where('type', ['pujas' => 'puja', 'chadhava' => 'chadhava', 'seva' => 'kumbh'][$tab])->with('payments')->paginate(10)],
            'prasad' => ['rows' => $booked()->whereHas('service', fn ($q) => $q->where('has_prasad', true))->where('status', '!=', 'pending_payment')->paginate(10)],
            'donations' => ['rows' => $user->donations()->with('campaign', 'payments')->latest('id')->paginate(10)],
            'registrations' => ['rows' => M\KumbhRegistration::where('user_id', $user->id)->latest()->paginate(10)],
            'payments' => ['rows' => $user->payments()->with('receipt', 'payable')->latest('id')->paginate(15)],
            'notifications' => ['rows' => $user->notifications()->paginate(20)],
            'favorites' => ['rows' => $user->favorites()->with('favoritable')->latest()->paginate(20)],
            'profile' => ['addresses' => $user->addresses, 'members' => $user->familyMembers],
        };

        return view('account.show', ['tab' => $tab, 'tabs' => self::TABS] + $data);
    }

    public function booking(Request $request, string $reference)
    {
        $booking = $request->user()->bookings()->with('histories', 'media', 'payments', 'temple', 'slot')->where('reference', $reference)->firstOrFail();

        return view('account.booking', ['booking' => $booking]);
    }

    public function profile(Request $request, MediaService $media)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'mobile' => ['nullable', 'regex:/^[0-9]{10,15}$/', Rule::unique('users')->ignore($user->id)],
            'gotra' => 'nullable|string|max:100', 'city' => 'nullable|string|max:100', 'state' => 'nullable|string|max:100',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        unset($data['photo']);
        if ($request->hasFile('photo')) {
            $media->delete($user->avatar);
            $data['avatar'] = $media->image($request->file('photo'), 'avatars');
        }
        $data['notification_prefs'] = ['email' => $request->boolean('pref_email'), 'sms' => $request->boolean('pref_sms')];
        if ($user->email !== ($data['email'] ?? null)) {
            $user->forceFill(['email_verified_at' => null]);
        }
        if ($user->mobile !== ($data['mobile'] ?? null)) {
            $user->forceFill(['mobile_verified_at' => null]);
        }
        $user->update($data);

        return back()->with('status', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'nullable|string', 'password' => 'required|confirmed|min:8']);
        if (! Hash::check((string) ($data['current_password'] ?? ''), $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'Current password is incorrect. Use "Forgot password" if you signed up with OTP.']);
        }
        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password changed.');
    }

    public function addMember(Request $request)
    {
        $request->user()->familyMembers()->create($request->validate(['name' => 'required|string|max:120', 'relation' => 'nullable|string|max:60', 'gotra' => 'nullable|string|max:100']));

        return back()->with('status', 'Family member added.');
    }

    public function addAddress(Request $request)
    {
        $request->user()->addresses()->create($request->validate([
            'label' => 'required|string|max:40', 'name' => 'required|string|max:120', 'mobile' => BookingController::MOBILE,
            'line1' => 'required|string|max:200', 'city' => 'required|string|max:100', 'state' => 'required|string|max:100', 'pincode' => 'required|string|max:12',
        ]));

        return back()->with('status', 'Address added.');
    }

    public function remove(Request $request, string $what, int $id)
    {
        $relation = ['member' => 'familyMembers', 'address' => 'addresses'][$what] ?? abort(404);
        $request->user()->{$relation}()->whereKey($id)->firstOrFail()->delete();

        return back()->with('status', 'Removed.');
    }

    public function favorite(Request $request, string $type, int $id)
    {
        $class = ['temple' => M\Temple::class, 'darshan' => M\Darshan::class, 'article' => M\Article::class, 'deity' => M\Deity::class][$type] ?? abort(404);
        $class::findOrFail($id);
        $where = ['favoritable_type' => $class, 'favoritable_id' => $id];
        $existing = $request->user()->favorites()->where($where)->first();
        $existing ? $existing->delete() : $request->user()->favorites()->create($where);

        return back()->with('status', $existing ? 'Removed from favorites.' : 'Added to favorites.');
    }
}
