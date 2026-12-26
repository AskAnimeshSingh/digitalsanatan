<x-layout :title="$article->title" :description="$article->excerpt ?: $article->body" :model="$article" :image="media_url($article->image)" :crumbs="['Sacred Library' => route('library.index'), $article->title => null]"
    :schema="[['@type' => 'Article', 'headline' => $article->title, 'image' => media_url($article->image), 'datePublished' => $article->created_at->toAtomString(), 'dateModified' => $article->updated_at->toAtomString(), 'author' => ['@id' => url('/').'#org'], 'publisher' => ['@id' => url('/').'#org']]]">
    <article class="container-x section max-w-3xl" x-data="{ lang: '{{ $article->body_hi && ! $article->body ? 'hi' : 'en' }}' }">
        <span class="badge">{{ \App\Models\Article::CATEGORIES[$article->category] ?? '' }}</span>
        <h1 class="mt-2 text-3xl text-maroon">{{ $article->title }}</h1>
        @if($article->title_hi)<p class="text-xl text-primary" lang="hi">{{ $article->title_hi }}</p>@endif
        @if($article->image)<x-img :path="$article->image" :alt="$article->title" :eager="true" class="mt-4 aspect-video w-full rounded-2xl"/>@endif
        <div class="mt-4 flex flex-wrap gap-2">
            @if($article->body && $article->body_hi)
                <button class="btn btn-sm" :class="lang === 'en' ? 'btn-primary' : 'btn-outline'" @click="lang = 'en'">English</button>
                <button class="btn btn-sm" :class="lang === 'hi' ? 'btn-primary' : 'btn-outline'" @click="lang = 'hi'">हिन्दी</button>
            @endif
            <button type="button" class="btn btn-outline btn-sm" data-share><x-lucide-share-2 class="size-4"/> Share</button>
            <form method="post" action="{{ route('account.favorite', ['article', $article->id]) }}">@csrf<button class="btn btn-outline btn-sm"><x-lucide-bookmark class="size-4"/> Bookmark</button></form>
        </div>
        @if($article->audio)<audio controls preload="none" class="mt-4 w-full" src="{{ media_url($article->audio) }}"></audio>@endif
        <div x-show="lang === 'en'" class="prose-content mt-5 text-lg">{!! $article->body !!}</div>
        <div x-show="lang === 'hi'" x-cloak class="prose-content mt-5 text-lg" lang="hi">{!! $article->body_hi !!}</div>
        @if($article->video_url)<div class="mt-6"><x-video :url="$article->video_url" :title="$article->title"/></div>@endif
        @if($related->isNotEmpty())<h2 class="mt-10 mb-3 text-2xl text-maroon">More like this</h2><div class="grid gap-3 sm:grid-cols-3">@foreach($related as $r)<x-card :href="route('library.show', $r->slug)" :title="$r->title" :image="$r->image"/>@endforeach</div>@endif
    </article>
</x-layout>
