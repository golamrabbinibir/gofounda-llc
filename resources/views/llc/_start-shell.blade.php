{{-- Wizard header: steps + title. Vars: $step (1-3), $product --}}
<div class="max-w-5xl mx-auto px-4 sm:px-6 pt-8">
    <a href="{{ route('home') }}#packages" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← Back to packages</a>
    <ol class="mt-5 flex items-center gap-2 text-xs sm:text-sm font-bold">
        @foreach([1 => 'Your business', 2 => 'Your account', 3 => 'Payment'] as $n => $label)
            <li class="flex items-center gap-2 {{ $n < 3 ? 'flex-1' : '' }}">
                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full {{ $n < $step ? 'bg-emerald-500 text-white' : ($n === $step ? 'bg-brand-600 text-white' : 'bg-slate-200 text-slate-500') }}">{!! $n < $step ? '✓' : $n !!}</span>
                <span class="{{ $n === $step ? 'text-slate-900' : 'text-slate-400' }}">{{ $label }}</span>
                @if($n < 3)<span class="h-px flex-1 {{ $n < $step ? 'bg-emerald-300' : 'bg-slate-200' }}"></span>@endif
            </li>
        @endforeach
    </ol>
</div>
