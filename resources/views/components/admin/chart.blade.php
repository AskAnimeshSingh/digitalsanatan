@props(['title', 'data'])
@php($max = max(1, ...(array_values($data) ?: [1])))
<div class="card p-4">
    <h2 class="mb-3 font-sans font-semibold">{{ $title }}</h2>
    @forelse($data as $label => $value)
        <div class="mb-1 flex items-center gap-2 text-xs">
            <span class="w-24 shrink-0 truncate capitalize text-stone-500" title="{{ $label }}">{{ $label }}</span>
            <span class="h-3 rounded-r bg-primary" style="width: {{ round($value / $max * 100 * 0.6, 1) }}%"></span>
            <span class="font-semibold">{{ number_format($value) }}</span>
        </div>
    @empty <p class="text-sm text-stone-400">No data yet.</p> @endforelse
</div>
