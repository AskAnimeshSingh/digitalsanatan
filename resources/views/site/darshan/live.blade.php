<x-layout title="Daily Darshan" :noindex="true" :crumbs="['Daily Darshan' => null]">
    <div class="container-x section max-w-3xl text-center">
        <x-heading title="Daily Darshan" :level="1"/>
        @if(! $optedIn)
            <div class="card p-6">
                <x-lucide-sun class="mx-auto size-12 text-primary"/>
                <p class="mt-3">Join Daily Darshan to watch the live darshan here.</p>
                <form method="post" action="{{ route('darshan.live') }}" class="mt-4">@csrf<input type="hidden" name="join" value="1"><button class="btn btn-primary" data-once>Start Daily Darshan</button></form>
            </div>
        @else
            @if(embed_url(setting('darshan.live_url')))
                @if(setting('darshan.live_title'))<h2 class="mb-3 text-xl text-maroon">{{ setting('darshan.live_title') }}</h2>@endif
                <x-video :url="setting('darshan.live_url')" :title="setting('darshan.live_title') ?: 'Live Darshan'"/>
            @else
                <x-empty>Live darshan is not on right now. Please check again soon.</x-empty>
            @endif
            @if($today)
                <div class="mt-6"><a class="btn btn-outline" href="{{ route('darshan.show', $today->id) }}">{{ $today->title }}</a></div>
            @endif
            <form method="post" action="{{ route('darshan.live') }}" class="mt-6">@csrf<button class="text-sm text-stone-500 underline">Turn off Daily Darshan</button></form>
        @endif
        <p class="mt-4"><a class="text-sm font-semibold text-primary" href="{{ route('darshan.index') }}">See past darshan</a></p>
    </div>
</x-layout>