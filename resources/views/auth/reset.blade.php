<x-layout title="Set New Password" :noindex="true">
    <div class="container-x section max-w-md">
        <form method="post" action="{{ route('password.update') }}" class="card space-y-3 p-6">@csrf
            <h1 class="text-2xl text-maroon">Set a new password</h1>
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="Email" type="email" :value="request('email')" :required="true"/>
            <x-field name="password" label="New password" type="password" :required="true"/>
            <x-field name="password_confirmation" label="Confirm password" type="password" :required="true"/>
            <button class="btn btn-primary w-full">Update password</button>
        </form>
    </div>
</x-layout>
