<x-layout title="Frequently Asked Questions" :crumbs="['FAQs' => null]" :schema="$groups->isNotEmpty() ? [['@type' => 'FAQPage', 'mainEntity' => $groups->flatten()->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->values()->all()]] : []">
    <div class="container-x section max-w-4xl">
        <x-heading title="Frequently Asked Questions" :level="1"/>
        @forelse($groups as $topic => $faqs)
            <h2 class="mt-6 mb-3 text-xl capitalize text-maroon">{{ $topic }}</h2>
            <x-faqs :faqs="$faqs"/>
        @empty <x-empty>No questions yet.</x-empty> @endforelse
    </div>
</x-layout>
