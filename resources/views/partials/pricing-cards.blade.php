{{-- Pricing cards. Needs $packages (Product collection). Optional: $tabs (top labels), $noHot. --}}
@php
    $n = $packages->count();
    $hotId = ($noHot ?? false) ? null : ($packages->firstWhere('is_featured', true) ?? $packages->get(intdiv($n, 2)))->id;
    $tabs = $tabs ?? ['Formation & Guidance', 'Most Popular', 'Experts on Deck', 'Complete Bundle'];
@endphp
<div class="mt-12 grid gap-6 sm:grid-cols-2 {{ $n >= 4 ? 'xl:grid-cols-4' : 'lg:grid-cols-3' }} items-stretch">
    @foreach($packages as $i => $p)
        @php
            $hot = $p->id === $hotId;
            $save = $p->compare_price && $p->compare_price > $p->price ? $p->compare_price - $p->price : null;
            $url = $p->type === 'llc_package' ? route('llc.start', $p) : route('products.show', $p);
        @endphp
        <div class="relative flex flex-col rounded-3xl border bg-white p-7 transition duration-300 hover:-translate-y-1 hover:shadow-xl {{ $hot ? 'border-brand-500 shadow-xl shadow-brand-500/10 ring-1 ring-brand-500 xl:-mt-3 xl:pb-10' : 'border-slate-200 shadow-sm' }}">
            @if($hot)<span class="absolute -top-3.5 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-brand-600 px-4 py-1 text-xs font-bold uppercase tracking-wider text-white shadow-md">★ Most popular</span>@endif

            <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-600">{{ $p->processing_time ?: ($tabs[$i % count($tabs)] ?? 'LLC Package') }}</span>
            <h3 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 leading-tight">{{ $p->title }}</h3>
            <p class="mt-2 min-h-[3.75rem] text-sm leading-relaxed text-slate-500">{{ $p->short_description }}</p>

            <div class="mt-5 flex flex-wrap items-end gap-x-2 gap-y-1">
                <span class="text-5xl font-extrabold tracking-tight text-slate-900">{{ money($p->price) }}</span>
                @if($save)<span class="mb-2 text-base font-semibold text-slate-400 line-through">{{ money($p->compare_price) }}</span>@endif
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                <span class="font-semibold text-slate-500">one-time{{ $p->ask_state ? ' + state filing fee' : '' }}</span>
                @if($save)<span class="rounded-md bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800">Save {{ money($save) }}</span>@endif
            </div>

            <a href="{{ $url }}" class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl px-6 py-3.5 text-sm font-bold transition {{ $hot ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/25 hover:bg-brand-700' : 'bg-slate-900 text-white hover:bg-slate-700' }}">Get started <span aria-hidden="true">→</span></a>
            @if($p->ask_state)<p class="mt-2 text-center text-[11px] text-slate-400">State fee is shown and added at checkout</p>@endif

            @if($p->features)
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">What's included</p>
                    <ul class="mt-3 space-y-3 text-sm text-slate-700">
                        @foreach($p->features as $f)
                        <li class="flex gap-3"><span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full {{ $hot ? 'bg-brand-600 text-white' : 'bg-brand-100 text-brand-700' }}"><svg viewBox="0 0 20 20" class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10.5l4 4 8-9"/></svg></span><span class="leading-snug">{{ $f }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endforeach
</div>
