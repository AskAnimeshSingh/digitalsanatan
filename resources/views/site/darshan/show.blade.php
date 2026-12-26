<x-layout :title="$darshan->title" :description="$darshan->message" :image="media_url($darshan->image)" :crumbs="['Daily Darshan' => route('darshan.index'), $darshan->title => null]">
    <article class="container-x section max-w-3xl text-center">
        <h1 class="text-3xl text-maroon">{{ $darshan->title }}</h1>
        <p class="text-sm text-stone-500">{{ $darshan->date->format('l, d M Y') }} @if($darshan->temple)· {{ $darshan->temple->name }}@endif</p>
        @if($darshan->image)<img src="{{ media_url($darshan->image) }}" alt="{{ $darshan->title }}" class="mx-auto mt-4 max-h-[75vh] rounded-2xl" fetchpriority="high">@endif
        <div class="mt-4 flex justify-center gap-2">
            @if($darshan->image)<a class="btn btn-primary btn-sm" href="{{ media_url($darshan->image) }}" download><x-lucide-download class="size-4"/> Download</a>@endif
            <button type="button" class="btn btn-outline btn-sm" data-share><x-lucide-share-2 class="size-4"/> Share</button>
            <form method="post" action="{{ route('account.favorite', ['darshan', $darshan->id]) }}">@csrf<button class="btn btn-outline btn-sm"><x-lucide-heart class="size-4"/> Favorite</button></form>
        </div>
        @if($darshan->message)<p class="mt-6 whitespace-pre-line text-lg">{{ $darshan->message }}</p>@endif
        @if($darshan->video_url)<div class="mt-6"><x-video :url="$darshan->video_url" :title="$darshan->title"/></div>@endif
        @if($darshan->aarti)<div class="card mt-6 p-6"><h2 class="text-xl text-maroon">Aarti</h2><p class="mt-2 whitespace-pre-line leading-loose">{{ $darshan->aarti }}</p></div>@endif
    </article>
</x-layout>
