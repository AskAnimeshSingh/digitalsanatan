<x-admin.layout title="Reports">
    <h1 class="mb-4 text-2xl text-maroon">Reports</h1>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($reports as $key => [$label])<a class="card flex items-center gap-2 p-4 font-semibold" href="{{ route('admin.report', $key) }}"><x-lucide-file-spreadsheet class="size-5 text-primary"/>{{ $label }}</a>@endforeach
    </div>
</x-admin.layout>
