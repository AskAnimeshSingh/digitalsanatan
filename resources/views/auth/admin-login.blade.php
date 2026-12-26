<x-layout title="Admin Login" :noindex="true">
    <div class="container-x section max-w-md">
        <div class="card p-6">
            <img src="{{ brand_logo() }}" alt="" width="80" height="80" class="mx-auto size-20">
            <h1 class="mt-2 text-center text-2xl text-maroon">Admin Login</h1>
            @auth
                <p class="mt-4 text-center text-sm">You are signed in as a devotee ({{ auth()->user()->name }}). Sign out first, then open the admin panel again.</p>
                <form method="post" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-primary w-full">Sign out</button></form>
            @else
                <form method="post" action="{{ route('login') }}" class="mt-4 space-y-3">@csrf
                    <div><label class="label" for="identifier">Admin email</label><input id="identifier" class="input" name="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username">
                        @error('identifier')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="password">Password</label><input id="password" class="input" type="password" name="password" required autocomplete="current-password"></div>
                    <button class="btn btn-primary w-full" data-once>Login</button>
                </form>
            @endauth
        </div>
    </div>
</x-layout>