{{-- Pricing cards. Needs $packages (Product collection). Optional: $tabs (top labels). --}}
@php
    $n = $packages->count();
    $hotId = ($noHot ?? false) ? null : ($packages->firstWhere('is_featured', true) ?? $packages->get(intdiv($n, 2)))->id;
    $icons = ['🚀', '⚡', '📦', '🏢', '🧾'];
    $tabs = $tabs ?? ['Formation & Guidance', 'Most Popular', 'Experts on Deck', 'Complete Bundle'];
@endphp
<div class="mt-10 grid gap-6 sm:grid-cols-2 {{ $n >= 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} items-stretch">
    @foreach($packages as $i => $p)
        @php
            $hot = $p->id === $hotId;
            $save = $p->compare_price && $p->compare_price > $p->price ? $p->compare_price - $p->price : null;
        @endphp
        <div class="flex flex-col rounded-[2rem] {{ $hot ? 'bg-gradient-to-b from-brand-500 to-violet-500 shadow-2xl shadow-brand-500/25 lg:-mt-4 lg:mb-0' : 'bg-brand-100' }} p-1.5">
            <div class="px-3 py-2.5 text-center text-sm font-bold {{ $hot ? 'text-white' : 'text-brand-900' }}">{{ $hot ? 'Most Popular' : ($p->processing_time ?: ($tabs[$i % 4] ?? 'LLC Package')) }}</div>
            <div class="flex flex-1 flex-col rounded-[1.6rem] p-6 {{ $hot ? 'bg-brand-50' : 'bg-white' }}">
                <span class="text-2xl">{{ $icons[$i % 5] }}</span>
                <h3 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 leading-tight">{{ $p->title }}</h3>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $p->short_description }}</p>
                <div class="mt-5 flex flex-wrap items-end gap-2">
                    @if($save)<span class="text-lg font-semibold text-slate-400 line-through">{{ money($p->compare_price) }}</span>@endif
                    <span class="text-4xl font-extrabold tracking-tight text-slate-900">{{ money($p->price) }}</span>
                    @if($save)<span class="mb-1.5 rounded-lg bg-emerald-300/80 px-2 py-0.5 text-xs font-bold text-emerald-900">Save {{ money($save) }}</span>@endif
                </div>
                @if($p->ask_state)<p class="mt-1 text-sm text-slate-500">+ state fee, paid after you order</p>@endif
                @if($p->features)
                    <p class="mt-6 text-sm text-slate-700">What's included in <b class="text-brand-700">{{ $p->title }}</b></p>
                    <ul class="mt-3 space-y-2.5 text-sm text-slate-800">
                        @foreach($p->features as $f)<li class="flex gap-2.5"><span class="mt-0.5 text-brand-600 font-bold">✓</span><span>{{ $f }}</span></li>@endforeach
                    </ul>
                @endif
                <div class="mt-auto pt-8 flex justify-end">
                    <a href="{{ ($p->type === 'llc_package' ? route('llc.start', $p) : route('products.show', $p)) }}" class="inline-flex items-center justify-center rounded-full bg-slate-900 px-7 py-3 text-sm font-bold text-white transition hover:bg-slate-700">Select Plan</a>
                </div>
            </div>
        </div>
    @endforeach
</div>
