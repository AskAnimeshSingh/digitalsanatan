@props(['path' => null, 'alt' => '', 'eager' => false, 'sizes' => '(min-width: 1024px) 33vw, 100vw'])
@if($path)
    @php
        $srcset = null;
        if (str_ends_with($path, '.webp') && ! str_starts_with($path, 'http')) {
            $stem = substr($path, 0, -5);
            $parts = [];
            foreach (\App\Services\MediaService::WIDTHS as $w) {
                if (is_file(str_starts_with($path, 'images/') ? public_path($stem.'-'.$w.'.webp') : public_path('uploads/'.$stem.'-'.$w.'.webp'))) $parts[] = media_url($stem.'-'.$w.'.webp').' '.$w.'w';
            }
            if ($parts) $srcset = implode(', ', $parts).', '.media_url($path).' 1600w';
        }
    @endphp
    <img src="{{ media_url($path) }}" @if($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $alt }}"
         @if($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async" {{ $attributes->class('object-cover') }}>
@else
    <div {{ $attributes->class('grid place-items-center hero-pattern text-gold') }} role="img" aria-label="{{ $alt }}"><span class="font-display text-5xl">ॐ</span></div>
@endif
