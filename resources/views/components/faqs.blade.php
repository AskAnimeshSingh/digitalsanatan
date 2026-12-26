@props(['faqs'])
<div class="space-y-2">
    @foreach($faqs as $faq)
        <details class="card group p-4">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold"><h3 class="font-sans text-base">{{ $faq->question }}</h3><x-lucide-chevron-down class="size-4 shrink-0 transition group-open:rotate-180"/></summary>
            <p class="mt-2 whitespace-pre-line text-sm text-stone-700">{{ $faq->answer }}</p>
        </details>
    @endforeach
</div>
