<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Donation;
use App\Models\KumbhRegistration;
use App\Models\Payment;
use App\Models\User;
use App\Services\MailConfig;
use App\Services\Notifier;
use App\Services\OtpService;
use App\Support\Activity;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['identifier' => 'required|string|max:190', 'password' => 'required|string']);
        $field = str_contains($data['identifier'], '@') ? 'email' : 'mobile';
        $user = User::where($field, $data['identifier'])->first();

        // Per account as well as per IP, so guessing from many addresses is slowed too.
        $attempts = 'login:'.strtolower($data['identifier']);
        if (RateLimiter::tooManyAttempts($attempts, 10)) {
            throw ValidationException::withMessages(['identifier' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($attempts) / 60).' minute(s), or log in with OTP.']);
        }

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($attempts, 900);
            throw ValidationException::withMessages(['identifier' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($attempts);

        // Second step for staff: a code sent to their email.
        if ($user->is_staff && ($user->two_factor || setting('security.admin_2fa') === '1') && $user->email) {
            app(OtpService::class)->send($user->email);
            $request->session()->put(['otp.identifier' => $user->email, 'otp.purpose' => 'staff', 'otp.remember' => $request->boolean('remember')]);

            return redirect()->route('otp.verify');
        }

        return $this->signIn($request, $user, $request->boolean('remember'));
    }

    public function otpRequest(Request $request, OtpService $otp)
    {
        $data = $request->validate(['identifier' => ['required', 'regex:/^([0-9]{10,15}|[^@\s]+@[^@\s]+\.[^@\s]+)$/']], ['identifier.regex' => 'Enter a valid mobile number or email.']);
        $otp->send($data['identifier']);
        $request->session()->put(['otp.identifier' => $data['identifier'], 'otp.purpose' => 'login', 'otp.remember' => true]);

        return redirect()->route('otp.verify');
    }

    public function otpForm(Request $request)
    {
        abort_unless($request->session()->has('otp.identifier'), 404);

        return view('auth.otp', ['identifier' => $request->session()->get('otp.identifier')]);
    }

    public function otpVerify(Request $request, OtpService $otp)
    {
        $data = $request->validate(['code' => 'required|digits:6', 'name' => 'nullable|string|max:120']);
        $identifier = (string) $request->session()->get('otp.identifier');
        $purpose = $request->session()->get('otp.purpose');

        if ($identifier === '' || ! $otp->verify($identifier, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Invalid or expired OTP.']);
        }

        $field = str_contains($identifier, '@') ? 'email' : 'mobile';
        $user = User::where($field, $identifier)->first();

        // Staff must use the password flow; an OTP alone never opens a staff account.
        if ($user?->is_staff && $purpose !== 'staff') {
            throw ValidationException::withMessages(['code' => 'Please sign in with your password.']);
        }
        if (! $user) {
            $user = User::create([$field => $identifier, 'name' => $data['name'] ?: 'Devotee', 'password' => Str::random(40)]);
        }
        abort_unless($user->is_active, 403, 'This account is suspended.');
        $verified = $field.'_verified_at';
        if (! $user->{$verified}) {
            // Someone else may have registered this number or address first. Its real owner has now
            // proven it, so any password and sessions set before that proof stop working.
            if (! $user->is_staff && ! $user->wasRecentlyCreated) {
                $user->forceFill(['password' => Str::random(40), 'remember_token' => Str::random(60)]);
            }
            $user->forceFill([$verified => now()])->save();
        }

        $remember = (bool) $request->session()->pull('otp.remember');
        $request->session()->forget('otp');
        $this->claimGuestRecords($user, $field, $identifier);

        return $this->signIn($request, $user, $remember && ! $user->is_staff);
    }

    public function register(Request $request, Notifier $notifier)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users')],
            'mobile' => ['nullable', 'regex:/^[0-9]{10,15}$/', Rule::unique('users')],
            'password' => ['required', 'confirmed', 'min:8'],
            'consent' => 'accepted',
        ]);
        $user = User::create(collect($data)->except('consent')->all());
        $notifier->send('welcome', ['name' => $user->name], $user->email, $user->mobile, $user);

        return $this->signIn($request, $user, false);
    }

    /** Guest bookings are linked only for the contact detail just proven by OTP. */
    private function claimGuestRecords(User $user, string $field, string $value): void
    {
        Booking::whereNull('user_id')->where($field, $value)->update(['user_id' => $user->id]);
        Donation::whereNull('user_id')->where($field, $value)->update(['user_id' => $user->id]);
        KumbhRegistration::whereNull('user_id')->where($field, $value)->update(['user_id' => $user->id]);
        Payment::whereNull('user_id')->where(fn ($q) => $q
            ->whereHasMorph('payable', [Booking::class, Donation::class, KumbhRegistration::class], fn ($p) => $p->where('user_id', $user->id)))->update(['user_id' => $user->id]);
    }

    private function signIn(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        if ($user->is_staff) {
            Activity::log('login', "{$user->name} signed in");
        }

        return redirect()->intended($user->is_staff ? route('admin.dashboard') : route('account'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        MailConfig::apply();
        Password::sendResetLink($request->only('email'));

        // Same answer whether or not the account exists.
        return back()->with('status', 'If that email is registered, a reset link has been sent.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|confirmed|min:8']);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Password updated. Please sign in.');
    }
}
