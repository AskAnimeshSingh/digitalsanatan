@php
    $id = 'f_'.str_replace(['.', '[', ']'], '_', $key);
    $old = old($key, $value);
    if ($old instanceof \DateTimeInterface) $old = $old->format($f->type === 'datetime' ? 'Y-m-d\TH:i' : 'Y-m-d');
    if ($f->type === 'lines' && is_array($old)) $old = implode("\n", $old);
    $required = $f->isRequired() && ! ($inRepeater ?? false);
@endphp
@if($f->type === 'checkbox')
    <label class="flex items-center gap-2 pt-6 text-sm font-semibold"><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="1" class="size-4 accent-orange-600" @checked($old)> {{ $f->label }}</label>
@else
    <label class="label" for="{{ $id }}">{{ $f->label }} @if($required)<span class="text-red-600">*</span>@endif</label>
    @switch($f->type)
        @case('textarea') @case('lines')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="4" class="input" @required($required)>{{ $old }}</textarea> @break
        @case('richtext')
            <input id="{{ $id }}" type="hidden" name="{{ $name }}" value="{{ $old }}"><trix-editor input="{{ $id }}" class="prose-content min-h-40 rounded-lg bg-white"></trix-editor> @break
        @case('select')
            <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required)>
                @if(! $f->isRequired() || ($inRepeater ?? false))<option value="">—</option>@endif
                @foreach($f->options as $k => $v)<option value="{{ $k }}" @selected((string) $old === (string) $k)>{{ $v }}</option>@endforeach
            </select> @break
        @case('image') @case('audio') @case('video')
            @if($value && $f->type === 'image')<img src="{{ media_url($value) }}" alt="" class="mb-2 h-24 rounded object-cover">@elseif($value)<p class="mb-1 text-xs">Current: <a class="text-primary" href="{{ media_url($value) }}" target="_blank">open file</a></p>@endif
            <input id="{{ $id }}" type="file" name="{{ $name }}" class="input" accept="{{ ['image' => 'image/*', 'audio' => 'audio/*', 'video' => 'video/mp4,video/webm'][$f->type] }}">
            @if($value && ! ($inRepeater ?? false))<label class="mt-1 block text-xs"><input type="checkbox" name="remove_{{ $name }}" value="1"> Remove current file</label>@endif @break
        @case('gallery')
            @if($value)<div class="mb-2 flex flex-wrap gap-2">@foreach($value as $g)<label class="text-center text-xs"><img src="{{ media_url($g) }}" alt="" class="h-20 w-20 rounded object-cover"><input type="checkbox" name="remove_{{ $name }}[]" value="{{ $g }}"> remove</label>@endforeach</div>@endif
            <input id="{{ $id }}" type="file" name="{{ $name }}[]" multiple class="input" accept="image/*"> @break
        @default
            <input id="{{ $id }}" name="{{ $name }}" class="input" value="{{ $old }}" @required($required)
                   type="{{ ['number' => 'number', 'money' => 'number', 'email' => 'email', 'date' => 'date', 'datetime' => 'datetime-local', 'time' => 'time'][$f->type] ?? 'text' }}"
                   @if(in_array($f->type, ['money', 'number'])) step="any" min="0" @endif>
    @endswitch
    @if($f->help)<p class="mt-1 text-xs text-stone-500">{{ $f->help }}</p>@endif
    @error($key)<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
@endif
