@props(['title', 'sub' => null, 'back' => null])
<div class="flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if($back)<a href="{{ $back[1] }}" class="inline-flex items-center gap-1 text-[13px] font-medium text-slate-500 hover:text-slate-800">&larr; {{ $back[0] }}</a>@endif
        <h1 class="{{ $back ? 'mt-1' : '' }} text-[1.65rem] font-extrabold leading-tight tracking-tight text-slate-900">{{ $title }}</h1>
        @if($sub)<p class="mt-1 max-w-2xl text-sm text-slate-500">{{ $sub }}</p>@endif
    </div>
    @if(isset($actions) && ! $actions->isEmpty())<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endif
</div>
