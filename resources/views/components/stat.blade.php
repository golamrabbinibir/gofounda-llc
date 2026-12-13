@props(['label', 'value', 'caption' => null, 'icon' => null, 'tone' => 'orange'])
<div class="card !p-5 sm:!p-6">
    <p class="text-[11px] font-semibold uppercase tracking-[.1em] text-slate-500">{{ $label }}</p>
    <p class="mt-2 truncate text-[1.9rem] font-extrabold leading-tight tracking-tight text-slate-900">{{ $value }}</p>
    @if($caption)<p class="mt-1 truncate text-xs text-slate-500">{{ $caption }}</p>@endif
</div>
