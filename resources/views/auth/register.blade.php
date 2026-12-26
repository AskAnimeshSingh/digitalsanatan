<x-layout title="Create Account" :noindex="true">
    <div class="container-x section max-w-md">
        <form method="post" action="{{ route('register') }}" class="card space-y-3 p-6">@csrf
            <h1 class="text-2xl text-maroon">Create your account</h1>
            <x-field name="name" label="Full name" :required="true"/>
            <x-field name="email" label="Email" type="email" :required="true"/>
            <x-field name="mobile" label="Mobile number" type="tel"/>
            <x-field name="password" label="Password (8+ characters)" type="password" :required="true"/>
            <x-field name="password_confirmation" label="Confirm password" type="password" :required="true"/>
            <label class="flex gap-2 text-sm"><input type="checkbox" name="consent" value="1" required> <span>I accept the <a class="underline" href="{{ url('terms-and-conditions') }}">terms</a> and <a class="underline" href="{{ url('privacy-policy') }}">privacy policy</a>.</span></label>
            <button class="btn btn-primary w-full" data-once>Register</button>
        </form>
    </div>
</x-layout>
