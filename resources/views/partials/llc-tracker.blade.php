{{-- LLC formation progress. $step = step in progress (8 = all done, 0 = just an overview). --}}
@php
    $step = $step ?? 0;
    $stages = \App\Models\Order::LLC_STAGES;
@endphp
<ol class="relative grid gap-0 sm:grid-cols-7">
    @foreach($stages as $n => [$title, $text, $time])
        @php
            $done = $step > 0 && ($n < $step || ($n === 7 && $step === 8));
            $now = $step > 0 && $n === $step && $step <= 7;
        @endphp
        <li class="relative flex gap-3 sm:flex-col sm:items-center sm:gap-2 sm:text-center pb-6 sm:pb-0 last:pb-0">
            @if(! $loop->last)
                <span class="absolute left-[1.05rem] top-9 h-[calc(100%-2.25rem)] w-0.5 sm:hidden {{ $done ? 'bg-brand-500' : 'bg-slate-200' }}"></span>
                <span class="absolute hidden sm:block top-[1.05rem] left-1/2 h-0.5 w-full {{ $done ? 'bg-brand-500' : 'bg-slate-200' }}"></span>
            @endif
            <span class="relative z-10 grid h-9 w-9 shrink-0 place-items-center rounded-full text-sm font-bold ring-4 ring-white
                {{ $done ? 'bg-brand-600 text-white' : ($now ? 'bg-gradient-to-br from-brand-600 to-violet-600 text-white shadow-lg shadow-brand-500/40' : ($step === 0 ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-400')) }}">
                @if($done)✓@else{{ $n }}@endif
            </span>
            <div class="min-w-0 sm:px-1">
                <p class="text-sm font-bold leading-tight {{ $now ? 'text-brand-700' : ($done || $step === 0 ? 'text-slate-900' : 'text-slate-400') }}">{{ $title }}</p>
                @if($now)<p class="mt-0.5 text-xs text-slate-600">{{ $text }}</p><span class="mt-1 inline-block rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-700">In progress</span>
                @elseif($step === 0)<p class="mt-0.5 text-xs text-slate-500">{{ $time }}</p>@endif
            </div>
        </li>
    @endforeach
</ol>
