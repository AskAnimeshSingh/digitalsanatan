<x-admin.layout title="Settings">
    <h1 class="mb-4 text-2xl text-maroon">Settings</h1>
    <div class="mb-4 flex gap-2 overflow-x-auto">@foreach($tabs as $key => $t)<a class="btn btn-sm shrink-0 {{ $tab === $key ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.settings', $key) }}">{{ $t['label'] }}</a>@endforeach</div>
    <form method="post" action="{{ route('admin.settings.update', $tab) }}" enctype="multipart/form-data" class="card grid gap-4 p-4 sm:grid-cols-2 sm:p-6">@csrf @method('put')
        @foreach($fields as $key => $f)
            @php([$label, $type] = $f) @php($name = str_replace('.', '__', $key)) @php($value = $type === 'secret' ? null : setting($key))
            <div class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}">
                @if($type === 'checkbox')
                    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="{{ $name }}" value="1" class="size-4 accent-orange-600" @checked($value === '1')> {{ $label }}</label>
                @else
                    <label class="label" for="{{ $name }}">{{ $label }}</label>
                    @if($type === 'textarea')<textarea id="{{ $name }}" class="input" rows="4" name="{{ $name }}">{{ old($name, $value) }}</textarea>
                    @elseif(str_starts_with($type, 'select:'))
                        <select id="{{ $name }}" class="input" name="{{ $name }}">@foreach(explode(',', substr($type, 7)) as $pair)@php([$k, $v] = explode('=', $pair))<option value="{{ $k }}" @selected(old($name, $value) === $k)>{{ $v }}</option>@endforeach</select>
                    @elseif($type === 'image')
                        @if($value || str_starts_with($key, 'brand.'))<img src="{{ media_url($value, str_starts_with($key, 'brand.') ? 'images/brand/'.($key === 'brand.favicon' ? 'favicon.png' : 'logo.webp') : null) }}" alt="" class="mb-2 h-20 object-contain">@endif
                        <input id="{{ $name }}" class="input" type="file" name="{{ $name }}" accept="image/*">
                        @if($value)<label class="text-xs"><input type="checkbox" name="remove_{{ $name }}" value="1"> Remove (use default)</label>@endif
                    @elseif($type === 'audio')
                        <audio controls preload="none" class="mb-2 w-full" src="{{ media_url($value, 'sounds/temple-bell.wav') }}"></audio>
                        <input id="{{ $name }}" class="input" type="file" name="{{ $name }}" accept=".mp3,.wav,.ogg">
                        @if($value)<label class="text-xs"><input type="checkbox" name="remove_{{ $name }}" value="1"> Remove (use default)</label>@endif
                    @elseif($type === 'secret')
                        <input id="{{ $name }}" class="input" type="password" name="{{ $name }}" autocomplete="new-password" placeholder="{{ setting($key) ? '•••••••• saved. Leave blank to keep.' : 'Not set' }}">
                        @if(setting($key))<label class="text-xs"><input type="checkbox" name="clear_{{ $name }}" value="1"> Clear saved value</label>@endif
                    @else<input id="{{ $name }}" class="input" type="{{ $type === 'color' ? 'color' : ($type === 'number' ? 'number' : 'text') }}" name="{{ $name }}" value="{{ old($name, $value ?? ($type === 'color' ? ['theme.primary' => '#e8620c', 'theme.maroon' => '#7a1418', 'theme.gold' => '#d9a128', 'theme.ivory' => '#fff9ef'][$key] : '')) }}">
                    @endif
                @endif
                @if(isset($f[2]))<p class="mt-1 text-xs text-stone-500 break-words">{{ $f[2] }}</p>@endif
                @error($name)<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <button class="btn btn-primary sm:col-span-2">Save settings</button>
    </form>
    @if(in_array($tab, ['mail', 'messaging']))
        <form method="post" action="{{ route('admin.settings.test') }}" class="card mt-4 flex flex-wrap items-end gap-2 p-4">@csrf
            <div><label class="label">Send a test (save settings first)</label><select class="input" name="channel">@if($tab === 'mail')<option value="email">Email</option>@else<option value="sms">SMS</option><option value="whatsapp">WhatsApp</option>@endif</select></div>
            <div class="grow"><input class="input" name="to" placeholder="{{ $tab === 'mail' ? 'Email address' : 'Mobile number' }}" required></div>
            <button class="btn btn-outline">Send test</button>
        </form>
    @endif
</x-admin.layout>
