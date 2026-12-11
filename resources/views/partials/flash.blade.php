@if(session('status') || $errors->any())
{{-- Floating toast: sits on top of the page (never pushes the layout down) and hides itself. --}}
<div class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex justify-center px-4" x-data="{show:true}" x-init="setTimeout(() => show = false, {{ $errors->any() ? 9000 : 4000 }})" x-show="show" x-transition.opacity.duration.300ms x-cloak>
    <div class="pointer-events-auto w-full max-w-md space-y-2">
    @if(session('status'))
        <div class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-lg">
            <span>{{ session('status') }}</span><button type="button" @click="show=false" class="text-emerald-600">✕</button>
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-lg">
            <div class="flex items-start justify-between gap-3"><ul class="list-disc space-y-0.5 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul><button type="button" @click="show=false" class="text-rose-600">✕</button></div>
        </div>
    @endif
    </div>
</div>
@endif
