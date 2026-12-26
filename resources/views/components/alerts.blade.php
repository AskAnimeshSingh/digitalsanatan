<div {{ $attributes }}>
    @if(session('status'))
        <div class="mb-3 rounded-xl border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900" role="status" data-ring>{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-3 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
            <strong>Please check the following:</strong>
            <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
</div>
