<x-layout title="Forgot Password" :noindex="true">
    <div class="container-x section max-w-md">
        <form method="post" action="{{ route('password.email') }}" class="card space-y-3 p-6">@csrf
            <h1 class="text-2xl text-maroon">Reset your password</h1>
            <x-field name="email" label="Email" type="email" :required="true"/>
            <button class="btn btn-primary w-full" data-once>Send reset link</button>
        </form>
    </div>
</x-layout>
