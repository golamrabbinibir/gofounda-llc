@if(session('status') || $errors->any())
<div class="{{ $flashClass ?? 'max-w-7xl mx-auto px-4 sm:px-6 mt-4' }}" x-data="{show:true}" x-show="show">
    @if(session('status'))
        <div class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <span>{{ session('status') }}</span><button @click="show=false" class="text-emerald-600">✕</button>
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 {{ session('status') ? 'mt-2' : '' }}">
            <ul class="list-disc pl-5 space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
</div>
@endif
