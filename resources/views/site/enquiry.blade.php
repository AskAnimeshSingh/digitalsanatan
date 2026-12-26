<x-layout :title="$form['title']" :description="$form['intro']" :crumbs="[$form['title'] => null]">
    <div class="container-x section max-w-3xl">
        <x-heading :title="$form['title']" :subtitle="$form['intro']" :level="1"/>
        <form method="post" action="{{ url()->current() }}" class="card grid gap-4 p-5 sm:grid-cols-2 sm:p-8">@csrf
            <x-field name="name" label="Full name" :required="true"/>
            <x-field name="mobile" label="Mobile number" type="tel" :required="true" inputmode="numeric"/>
            <x-field name="email" label="Email" type="email"/>
            <x-field name="subject" label="Subject"/>
            @foreach($form['extra'] as $key => $label)<x-field :name="'meta['.$key.']'" :label="$label"/>@endforeach
            <x-field name="message" label="Message" type="textarea" class="sm:col-span-2"/>
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
            <p class="text-xs text-stone-500 sm:col-span-2">By submitting you agree that we may contact you about this request. See our <a class="underline" href="{{ url('privacy-policy') }}">privacy policy</a>.</p>
            <button class="btn btn-primary sm:col-span-2" data-once>Submit</button>
        </form>
        @if($type === 'contact' && setting('contact.map_url'))<a class="btn btn-outline mt-4" href="{{ setting('contact.map_url') }}" target="_blank" rel="noopener"><x-lucide-map class="size-4"/> Open in Google Maps</a>@endif
    </div>
</x-layout>
