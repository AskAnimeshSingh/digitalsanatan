@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'options' => null, 'rows' => 3])
@php($key = str_replace(['[', ']'], ['.', ''], $name))
<div {{ $attributes->only('class') }}>
    <label class="label" for="f_{{ $key }}">{{ $label }} @if($required)<span class="text-red-600">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="f_{{ $key }}" name="{{ $name }}" rows="{{ $rows }}" class="input" @required($required)>{{ old($key, $value) }}</textarea>
    @elseif($options !== null)
        <select id="f_{{ $key }}" name="{{ $name }}" class="input" @required($required)>
            @foreach($options as $k => $v)<option value="{{ $k }}" @selected((string) old($key, $value) === (string) $k)>{{ $v }}</option>@endforeach
        </select>
    @else
        <input id="f_{{ $key }}" type="{{ $type }}" name="{{ $name }}" class="input" value="{{ $type === 'password' ? '' : old($key, $value) }}" @required($required) {{ $attributes->except('class') }}>
    @endif
    @error($key)<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
</div>
