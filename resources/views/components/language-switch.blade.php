@php($other = app()->getLocale() === 'hi' ? 'en' : 'hi')
<a href="{{ route('language', $other) }}" rel="nofollow" translate="no" lang="{{ $other }}" aria-label="{{ $other === 'hi' ? 'हिन्दी में देखें' : 'View in English' }}"
   class="shrink-0 rounded-full border border-primary/50 bg-white px-2.5 py-1.5 text-xs font-bold text-maroon hover:bg-primary/10">{{ $other === 'hi' ? 'हिं' : 'EN' }}</a>
