<x-admin.layout :title="$r->singular">
    <a class="text-sm text-primary" href="{{ route('admin.resource.index', $r->key) }}">← {{ $r->title }}</a>
    <h1 class="mb-4 text-2xl text-maroon">{{ $record->exists ? 'Edit' : 'Add' }} {{ $r->singular }}</h1>

    @if($record->exists && ($details = $r->details($record)))
        <dl class="card mb-4 grid gap-x-6 p-4 text-sm sm:grid-cols-2">
            @foreach($details as $k => $v)@if(filled($v))<div class="flex justify-between gap-3 border-b border-stone-100 py-1.5"><dt class="text-stone-500">{{ $k }}</dt><dd class="text-right font-semibold break-words min-w-0">{{ is_array($v) ? implode(', ', $v) : $v }}</dd></div>@endif @endforeach
        </dl>
        @foreach($r->links($record) as $label => $url)<a class="btn btn-outline btn-sm mb-3 mr-2" href="{{ $url }}">{{ $label }}</a>@endforeach
    @endif

    @if($fields && ($r->canEdit || ! $record->exists) && auth()->user()->can($r->key.'.manage'))
        <form method="post" enctype="multipart/form-data" action="{{ $record->exists ? route('admin.resource.update', [$r->key, $record->id]) : route('admin.resource.store', $r->key) }}">
            @csrf @if($record->exists) @method('put') @endif
            <div class="card grid gap-4 p-4 sm:grid-cols-2 sm:p-6">
                @foreach($fields as $f)
                    <div class="{{ $f->full ? 'sm:col-span-2' : '' }} min-w-0">
                        @if($f->type === 'repeater')
                            @include('admin.resource.repeater', ['f' => $f])
                        @else
                            @include('admin.resource.input', ['f' => $f, 'name' => $f->name, 'key' => $f->name, 'value' => $record->exists ? $record->getAttribute($f->name) : $f->default])
                        @endif
                    </div>
                @endforeach
            </div>
            @if($r->seo)
                <details class="card mt-4 p-4 sm:p-6" @if($errors->has('seo.*')) open @endif>
                    <summary class="cursor-pointer font-semibold text-maroon">SEO and social sharing</summary>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach(\App\Admin\SeoFields::all() as $f)
                            <div class="{{ $f->full ? 'sm:col-span-2' : '' }}">@include('admin.resource.input', ['f' => $f, 'name' => 'seo['.$f->name.']', 'key' => 'seo.'.$f->name, 'value' => $record->exists ? $record->seo?->{$f->name} : null])</div>
                        @endforeach
                    </div>
                </details>
            @endif
            <button class="btn btn-primary mt-4">Save {{ $r->singular }}</button>
        </form>
    @endif
</x-admin.layout>
