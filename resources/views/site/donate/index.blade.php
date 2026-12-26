<x-layout title="Donate" description="Support annadan, gau seva, temple development and more." :crumbs="['Donate' => null]">
    <div class="container-x section">
        <x-heading title="Donation Campaigns" subtitle="Daan given with devotion, used with care." :level="1"/>
        <a href="{{ route('donate.general') }}" class="card hero-pattern mb-6 flex flex-wrap items-center justify-between gap-3 p-6 text-white">
            <span><strong class="font-display text-2xl">General Donation</strong><span class="block text-white/80">Offer any amount towards the foundation's seva.</span></span><span class="btn btn-gold">Donate now</span>
        </a>
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">@foreach($campaigns as $c)<x-campaign :campaign="$c"/>@endforeach</div>
        <div class="mt-6">{{ $campaigns->links() }}</div>
    </div>
</x-layout>
