<x-layout title="Login" :noindex="true">
    <div class="container-x section max-w-md">
        <div class="card p-6" x-data="{ mode: '{{ $errors->has('password') ? 'password' : 'otp' }}' }">
            <img src="{{ brand_logo() }}" alt="" width="80" height="80" class="mx-auto size-20">
            <h1 class="mt-2 text-center text-2xl text-maroon">Devotee Login</h1>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" class="btn btn-sm" :class="mode === 'otp' ? 'btn-primary' : 'btn-outline'" @click="mode = 'otp'">Login with OTP</button>
                <button type="button" class="btn btn-sm" :class="mode === 'password' ? 'btn-primary' : 'btn-outline'" @click="mode = 'password'">Password</button>
            </div>
            <form x-show="mode === 'otp'" method="post" action="{{ route('otp.request') }}" class="mt-4 space-y-3">@csrf
                <x-field name="identifier" label="Mobile number or email" :required="true"/>
                <p class="text-xs text-stone-500">Mobile numbers receive the code on WhatsApp or SMS. Email addresses receive it by email.</p>
                <button class="btn btn-primary w-full" data-once>Send OTP</button>
            </form>
            <form x-show="mode === 'password'" x-cloak method="post" action="{{ route('login') }}" class="mt-4 space-y-3">@csrf
                <div><label class="label" for="lid">Email or mobile *</label><input id="lid" class="input" name="identifier" value="{{ old('identifier') }}" required autocomplete="username"></div>
                <div><label class="label" for="lpw">Password *</label><input id="lpw" class="input" type="password" name="password" required autocomplete="current-password"></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
                <button class="btn btn-primary w-full" data-once>Login</button>
                <a class="block text-center text-sm text-primary" href="{{ route('password.request') }}">Forgot password?</a>
            </form>
            <p class="mt-4 text-center text-sm">New here? <a class="font-semibold text-primary" href="{{ route('register') }}">Create an account</a></p>
        </div>
    </div>
</x-layout>
