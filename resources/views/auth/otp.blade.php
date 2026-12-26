<x-layout title="Verify OTP" :noindex="true">
    <div class="container-x section max-w-md">
        <form method="post" action="{{ url('otp') }}" class="card space-y-3 p-6">@csrf
            <h1 class="text-2xl text-maroon">Enter OTP</h1>
            <p class="text-sm text-stone-600">We sent a 6 digit code to <strong>{{ $identifier }}</strong>.</p>
            <x-field name="code" label="OTP" :required="true" inputmode="numeric" maxlength="6" autocomplete="one-time-code"/>
            <x-field name="name" label="Your name (first time only)"/>
            <button class="btn btn-primary w-full" data-once>Verify and continue</button>
            <a class="block text-center text-sm text-primary" href="{{ route('login') }}">Start again</a>
        </form>
    </div>
</x-layout>
