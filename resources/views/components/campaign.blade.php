@props(['campaign'])
@php($pct = $campaign->target_amount > 0 ? min(100, round($campaign->raised / $campaign->target_amount * 100)) : null)
<x-card :href="route('donate.show', $campaign->slug)" :title="$campaign->title" :image="$campaign->image" :text="$campaign->excerpt" cta="Donate">
    <div class="mt-3 text-sm">
        @if($pct !== null)
            <div class="h-2 overflow-hidden rounded-full bg-cream" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full bg-primary" style="width: {{ $pct }}%"></div></div>
            <p class="mt-1">{{ money($campaign->raised) }} raised of {{ money($campaign->target_amount) }}</p>
        @elseif($campaign->raised > 0)
            <p>{{ money($campaign->raised) }} raised</p>
        @endif
    </div>
</x-card>
