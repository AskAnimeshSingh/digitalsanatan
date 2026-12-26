<x-layout title="Share a video, photo or blog" :noindex="true" :crumbs="['Videos' => route('videos'), 'Upload' => null]">
    <div class="container-x section max-w-2xl" x-data="{ kind: '{{ old('kind', request('kind') === 'blog' ? 'blog' : 'media') }}' }">
        <x-heading title="Share with everyone" subtitle="Our team checks every upload before it goes live." :level="1"/>
        <div class="mb-4 grid grid-cols-2 gap-2">
            <button type="button" class="btn" :class="kind === 'media' ? 'btn-primary' : 'btn-outline'" @click="kind = 'media'"><x-lucide-clapperboard class="size-4"/> Video / photo</button>
            <button type="button" class="btn" :class="kind === 'blog' ? 'btn-primary' : 'btn-outline'" @click="kind = 'blog'"><x-lucide-pen-line class="size-4"/> Blog</button>
        </div>
        <form method="post" action="{{ route('reels.store') }}" enctype="multipart/form-data" class="card grid gap-4 p-5 sm:p-8">@csrf
            <input type="hidden" name="kind" :value="kind">
            <x-field name="title" label="Title" :required="true" maxlength="150"/>
            <template x-if="kind === 'media'">
                <div class="grid gap-4">
                    <div>
                        <x-field name="file" label="Video or photo" type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" :required="true"/>
                        <p class="mt-1 text-xs text-stone-500">Video (MP4, WebM or MOV) up to 100 MB, photo up to 10 MB.</p>
                    </div>
                    <x-field name="caption" label="Caption" type="textarea" maxlength="500"/>
                </div>
            </template>
            <template x-if="kind === 'blog'">
                <div class="grid gap-4">
                    <x-field name="body" label="Your blog (at least 100 characters)" type="textarea" rows="10" :required="true" maxlength="20000"/>
                    <x-field name="cover" label="Cover photo (optional)" type="file" accept="image/jpeg,image/png,image/webp"/>
                </div>
            </template>
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="consent" value="1" required class="mt-1 accent-orange-600"> I made this or have permission to share it, the people in it agree, and the foundation may show it on its website and social pages.</label>
            <button class="btn btn-primary" data-once><x-lucide-upload class="size-4"/> Send for approval</button>
        </form>
        @if($mine->isNotEmpty())
            <h2 class="mt-8 mb-3 text-xl text-maroon">Your uploads</h2>
            @foreach($mine as $post)
                <div class="card mb-2 flex items-center justify-between gap-3 p-3 text-sm">
                    <span class="min-w-0 break-words"><strong class="block">{{ $post->title }}</strong>@if($post->status === 'rejected' && $post->reject_reason)<span class="text-red-700">{{ $post->reject_reason }}</span>@endif</span>
                    <span class="badge shrink-0">{{ \App\Models\CommunityPost::STATUSES[$post->status] ?? $post->status }}</span>
                </div>
            @endforeach
        @endif
    </div>
</x-layout>
