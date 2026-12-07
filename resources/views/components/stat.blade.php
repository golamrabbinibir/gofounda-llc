@props(['label', 'value', 'caption' => null, 'icon' => 'chart', 'tone' => 'orange'])
@php
$t = ['orange' => ['#fdeee3','#d9480f'], 'emerald' => ['#dcfce7','#15803d'], 'sky' => ['#e0f2fe','#0369a1'], 'violet' => ['#ede9fe','#6d28d9'], 'rose' => ['#ffe4e6','#be123c'], 'amber' => ['#fef3c7','#b45309']][$tone] ?? ['#fdeee3','#d9480f'];
@endphp
<div class="card flex items-center gap-4 !p-5">
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl" style="background:{{ $t[0] }};color:{{ $t[1] }}"><x-icon :name="$icon" class="h-6 w-6"/></span>
    <div class="min-w-0"><p class="text-[11px] font-semibold uppercase tracking-[.1em] text-slate-400">{{ $label }}</p><p class="mt-0.5 truncate text-[1.45rem] font-extrabold leading-tight tracking-tight text-slate-900">{{ $value }}</p>@if($caption)<p class="truncate text-xs text-slate-500">{{ $caption }}</p>@endif</div>
</div>
