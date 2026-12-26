<x-admin.layout title="Analytics">
    <h1 class="text-2xl text-maroon">Website analytics</h1>
    <p class="mb-4 text-sm text-stone-500">Aggregated and anonymous. No individual visitor is identified. Last 30 days.</p>
    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        @foreach(['Active now' => $active, 'Page views' => number_format($views), 'Daily unique visitors (sum)' => number_format($visitors)] as $k => $v)<div class="card p-3"><p class="text-xs text-stone-500">{{ $k }}</p><p class="text-2xl font-bold text-maroon">{{ $v }}</p></div>@endforeach
    </div>
    <div class="grid gap-4 lg:grid-cols-3">@foreach($charts as $title => $data)<x-admin.chart :title="$title" :data="$data"/>@endforeach</div>
</x-admin.layout>
