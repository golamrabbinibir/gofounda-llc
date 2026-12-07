<div class="mt-5 flex gap-2 overflow-x-auto pb-1">
@foreach($items as [$v, $l, $n])
    <a href="{{ request()->fullUrlWithQuery([$param => $v ?: null, 'page' => null]) }}" class="inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-[13px] font-semibold transition {{ (string) $current === (string) $v ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:ring-slate-300' }}">{{ $l }}<span class="rounded-full px-1.5 py-px text-[11px] {{ (string) $current === (string) $v ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $n }}</span></a>
@endforeach
</div>
