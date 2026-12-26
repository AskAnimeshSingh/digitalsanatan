@php
    $isRelation = method_exists($record, $f->name);
    $rows = $record->exists ? ($isRelation ? $record->{$f->name}()->get()->all() : array_values((array) $record->{$f->name})) : [];
    $next = count($rows);
@endphp
<fieldset x-data="{ extra: {{ $next === 0 ? 1 : 0 }} }" class="rounded-xl border border-stone-200 p-3">
    <legend class="px-1 font-semibold text-maroon">{{ $f->label }}</legend>
    @foreach($rows as $i => $row)
        <div class="mb-3 grid gap-3 rounded-lg bg-stone-50 p-3 sm:grid-cols-3">
            @if($isRelation)<input type="hidden" name="{{ $f->name }}[{{ $i }}][id]" value="{{ $row->id }}">@else<input type="hidden" name="{{ $f->name }}[{{ $i }}][_index]" value="{{ $i }}">@endif
            @foreach($f->fields as $sub)
                <div>@include('admin.resource.input', ['f' => $sub, 'name' => "{$f->name}[{$i}][{$sub->name}]", 'key' => "{$f->name}.{$i}.{$sub->name}", 'value' => data_get($row, $sub->name), 'inRepeater' => true])</div>
            @endforeach
            <label class="self-end text-sm text-red-700"><input type="checkbox" name="{{ $f->name }}[{{ $i }}][_delete]" value="1"> Delete this row</label>
        </div>
    @endforeach
    @for($n = 0; $n < 6; $n++)
        @php($i = $next + $n)
        <template x-if="extra > {{ $n }}">
            <div class="mb-3 grid gap-3 rounded-lg bg-cream p-3 sm:grid-cols-3">
                @foreach($f->fields as $sub)
                    <div>@include('admin.resource.input', ['f' => $sub, 'name' => "{$f->name}[{$i}][{$sub->name}]", 'key' => "{$f->name}.{$i}.{$sub->name}", 'value' => $sub->default, 'inRepeater' => true])</div>
                @endforeach
            </div>
        </template>
    @endfor
    <button type="button" class="btn btn-outline btn-sm" x-show="extra < 6" @click="extra++">+ Add row</button>
    <span class="text-xs text-stone-500" x-show="extra >= 6">Save, then add more.</span>
</fieldset>
