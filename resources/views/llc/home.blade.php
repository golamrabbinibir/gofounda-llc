@extends('layouts.app')
@section('hide_footer_cta', '1')
@section('title', config('app.name').' — Start a US LLC from anywhere in the world')
@section('description', 'Form your US LLC online, get your EIN, a US business bank account and a US address. For founders in 150+ countries, no US visit needed.')
@push('seo')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->values()], JSON_UNESCAPED_SLASHES) !!}</script>
@endpush
@section('content')

<section class="relative overflow-hidden" style="background:radial-gradient(46rem 22rem at 50% -4rem,rgba(255,255,255,.55),transparent 70%),linear-gradient(180deg,#fde68f 0%,#fdeaa4 62%,#fff8dc 100%)">
    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 pt-12 sm:pt-20 text-center">
        <span class="inline-flex items-center gap-2 rounded-full border border-amber-400/60 bg-white/60 px-3.5 py-1 text-xs font-semibold text-amber-900">🌍 For founders anywhere in the world</span>
        <h1 class="mt-5 text-[2.2rem] sm:text-6xl font-extrabold tracking-tight leading-[1.08] text-slate-900">The easiest way to start your <span style="color:#a87a08">US company.</span></h1>
        <ul class="mx-auto mt-6 flex max-w-3xl flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-slate-700">
            @foreach(['LLC filing, EIN and bank guidance','Yearly compliance reminders','Real people in every step','No US residency, SSN or visit'] as $b)<li class="flex items-center gap-1.5"><span class="font-bold text-slate-800">✓</span>{{ $b }}</li>@endforeach
        </ul>
        <div class="mt-8 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 max-w-xs sm:max-w-none mx-auto">
            <a href="#packages" class="inline-flex items-center justify-center gap-2 rounded-full bg-slate-900 px-7 py-3.5 text-sm font-bold text-white shadow-lg transition hover:bg-slate-800">Start my LLC <span aria-hidden="true">→</span></a>
            <a href="{{ route('llc.calculator') }}" class="inline-flex items-center justify-center rounded-full border border-slate-800/30 bg-white px-7 py-3.5 text-sm font-bold text-slate-900 transition hover:bg-white/80">Calculate my cost</a>
        </div>
        <p class="mt-4 text-sm text-slate-700">Packages plus state fees · <a href="{{ route('llc.find') }}" class="font-semibold text-slate-900 underline">Not sure? Find my plan</a></p>

        {{-- journey --}}
        <div class="relative mx-auto mt-10 max-w-4xl rounded-2xl bg-white/80 px-2 py-5 ring-1 ring-slate-900/5 shadow-[0_12px_32px_-14px_rgba(76,29,149,.25)] backdrop-blur sm:px-8 sm:py-6">
            <div class="absolute left-[12.5%] right-[12.5%] top-[2.4rem] h-0.5 rounded-full bg-gradient-to-r from-amber-300 via-indigo-300 to-pink-300 sm:top-[4.3rem]"></div>
            <ol class="relative grid grid-cols-4 gap-x-1 sm:gap-x-3">
                <li class="text-center">
                    <p class="mb-2 hidden text-[10px] font-semibold uppercase tracking-wider text-slate-400 sm:block">Step 1</p>
                    <span class="mx-auto grid h-9 w-9 place-items-center rounded-full ring-4 sm:h-11 sm:w-11 bg-amber-100 text-amber-700 ring-amber-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg></span>
                    <p class="mt-2 text-[11px] font-bold leading-tight text-slate-900 sm:mt-2.5 sm:text-sm">Processing</p>
                    <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">We file your LLC</p>
                </li>
                <li class="text-center">
                    <p class="mb-2 hidden text-[10px] font-semibold uppercase tracking-wider text-slate-400 sm:block">Step 2</p>
                    <span class="mx-auto grid h-9 w-9 place-items-center rounded-full ring-4 sm:h-11 sm:w-11 bg-emerald-100 text-emerald-700 ring-emerald-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                    <p class="mt-2 text-[11px] font-bold leading-tight text-slate-900 sm:mt-2.5 sm:text-sm">Approved</p>
                    <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">Your LLC is official</p>
                </li>
                <li class="text-center">
                    <p class="mb-2 hidden text-[10px] font-semibold uppercase tracking-wider text-slate-400 sm:block">Step 3</p>
                    <span class="mx-auto grid h-9 w-9 place-items-center rounded-full ring-4 sm:h-11 sm:w-11 bg-indigo-100 text-indigo-700 ring-indigo-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10l9-6 9 6M5 10v8m4-8v8m6-8v8m4-8v8M3 20h18"/></svg></span>
                    <p class="mt-2 text-[11px] font-bold leading-tight text-slate-900 sm:mt-2.5 sm:text-sm">Bank approved</p>
                    <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">US business bank account</p>
                </li>
                <li class="text-center">
                    <p class="mb-2 hidden text-[10px] font-semibold uppercase tracking-wider text-slate-400 sm:block">Step 4</p>
                    <span class="mx-auto grid h-9 w-9 place-items-center rounded-full ring-4 sm:h-11 sm:w-11 bg-pink-100 text-pink-700 ring-pink-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8M15 7h6v6"/></svg></span>
                    <p class="mt-2 text-[11px] font-bold leading-tight text-slate-900 sm:mt-2.5 sm:text-sm">Run your business</p>
                    <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">Accept USD payments</p>
                </li>
            </ol>
        </div>

        {{-- product preview carousel (same on desktop and mobile) --}}
        <div class="relative mx-auto mt-6 h-[20.5rem] max-w-5xl overflow-hidden [--w:17.5rem] [--g:1rem] sm:[--w:20rem]"
             style="-webkit-mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent);mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent)"
             x-data="{ n: 4, idx: 4, anim: true,
                cardClass(i){ const d = i - this.idx; if (d === 0) return 'scale-100 opacity-100 z-10'; return (d < 0 ? '-rotate-3 ' : 'rotate-3 ') + 'scale-90 translate-y-4 ' + (Math.abs(d) === 1 ? 'opacity-80' : 'opacity-50'); },
                init(){ if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    setInterval(() => { this.idx++; if (this.idx === this.n * 2) { setTimeout(() => { this.anim = false; this.idx = this.n; setTimeout(() => this.anim = true, 60); }, 800); } }, 3200); } }">
            <div class="absolute left-1/2 top-3 flex gap-[var(--g)] transition-transform duration-700 ease-out" :class="anim ? '' : '!transition-none'"
                 :style="'transform:translateX(calc(-1 * (var(--w) / 2 + ' + idx + ' * (var(--w) + var(--g)))))'">
                @php($i = 0)
                @foreach(range(1, 3) as $copy)
                    @foreach(['tracker','compliance','documents','bank'] as $t)
                        @include('llc._preview-card', ['t' => $t, 'i' => $i])
                        @php($i++)
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="border-y border-brand-100 bg-brand-50/60 py-4">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm font-semibold text-brand-900">
        @foreach(['LLC filing','EIN','Registered agent','Operating agreement','Bank account guidance','Compliance reminders'] as $c)<span class="flex items-center gap-1.5"><span class="text-brand-600">✓</span>{{ $c }}</span>@endforeach
    </div>
</section>

{{-- packages --}}
<section id="packages" class="max-w-7xl mx-auto px-4 sm:px-6 mt-16 scroll-mt-16" x-data="{ cur: 'USD' }">
    <div class="text-center"><h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">LLC packages</h2><p class="mt-1 text-slate-500">Choose a package and pick your state when you order. The state filing fee is paid after you order, as the next step.</p></div>
    @if($packages->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-14 text-center text-slate-500">Packages are coming soon.</div>
    @else
        @include('partials.pricing-cards', ['packages' => $packages])
        <div class="card mt-6 flex flex-wrap items-center gap-3 p-4 text-sm">
            <span class="font-semibold text-slate-700">See approximate prices in</span>
            <select x-model="cur" class="input !w-auto !py-1.5">@foreach(config('llc_content.currencies') as $code => $c)<option value="{{ $code }}">{{ $code }}</option>@endforeach</select>
            <div class="flex flex-wrap gap-x-5 gap-y-1 text-slate-600">
                @foreach($packages as $p)<span>{{ $p->title }}: <b class="text-slate-900" x-text="(({{ json_encode(config('llc_content.currencies')) }})[cur][0]) + Math.round({{ (float) $p->price }} * ({{ json_encode(config('llc_content.currencies')) }})[cur][1]).toLocaleString()"></b></span>@endforeach
            </div>
            <span class="w-full text-xs text-slate-400">Estimate only. You always pay in USD from your wallet at the price shown above.</span>
        </div>
    @endif
</section>

{{-- how it works --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 mt-20" x-data="{ s: 0, t: null, go(i){ this.s = i; clearInterval(this.t); }, init(){ if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; this.t = setInterval(() => { this.s = (this.s + 1) % 4; }, 5000); } }">
    <div class="grid items-center gap-10 lg:grid-cols-2">
        <div>
            <span class="inline-flex rounded-full bg-brand-50 px-3.5 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-100">How it works</span>
            <h2 class="mt-4 text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.1] text-slate-900">From idea to open for business in <span class="bg-gradient-to-r from-brand-700 to-violet-600 bg-clip-text text-transparent">four steps.</span></h2>
            <div class="mt-8 space-y-2">
                <button type="button" @click="go(0)" class="flex w-full gap-4 rounded-2xl p-4 text-left transition" :class="s === 0 ? 'bg-white shadow-[0_14px_34px_-18px_rgba(76,29,149,.45)] ring-1 ring-slate-900/5' : 'opacity-60 hover:opacity-100'">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl transition" :class="s === 0 ? 'bg-gradient-to-br from-brand-600 to-violet-600 text-white' : 'bg-brand-50 text-brand-700'"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7H4a1 1 0 00-1 1v10a1 1 0 001 1h16a1 1 0 001-1V8a1 1 0 00-1-1zM8 7V5a1 1 0 011-1h6a1 1 0 011 1v2M3 13h18"/></svg></span>
                    <span class="min-w-0"><span class="block text-lg font-bold text-slate-900"><span class="text-brand-600">01</span> Tell us about your business</span><span class="mt-1 block text-sm text-slate-600">Choose a package and your state, then answer a few simple questions.</span><span class="mt-2 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">⏱ Under 10 minutes</span></span>
                </button>
                <button type="button" @click="go(1)" class="flex w-full gap-4 rounded-2xl p-4 text-left transition" :class="s === 1 ? 'bg-white shadow-[0_14px_34px_-18px_rgba(76,29,149,.45)] ring-1 ring-slate-900/5' : 'opacity-60 hover:opacity-100'">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl transition" :class="s === 1 ? 'bg-gradient-to-br from-brand-600 to-violet-600 text-white' : 'bg-brand-50 text-brand-700'"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z"/></svg></span>
                    <span class="min-w-0"><span class="block text-lg font-bold text-slate-900"><span class="text-brand-600">02</span> We file your LLC</span><span class="mt-1 block text-sm text-slate-600">We prepare and file your Articles of Organization with the state.</span><span class="mt-2 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">⏱ 1-5 business days</span></span>
                </button>
                <button type="button" @click="go(2)" class="flex w-full gap-4 rounded-2xl p-4 text-left transition" :class="s === 2 ? 'bg-white shadow-[0_14px_34px_-18px_rgba(76,29,149,.45)] ring-1 ring-slate-900/5' : 'opacity-60 hover:opacity-100'">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl transition" :class="s === 2 ? 'bg-gradient-to-br from-brand-600 to-violet-600 text-white' : 'bg-brand-50 text-brand-700'"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm5 3a2 2 0 100 4 2 2 0 000-4zm5 1h4m-4 3h3"/></svg></span>
                    <span class="min-w-0"><span class="block text-lg font-bold text-slate-900"><span class="text-brand-600">03</span> Get your EIN</span><span class="mt-1 block text-sm text-slate-600">We prepare the IRS application for your company tax number.</span><span class="mt-2 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">⏱ 1-5 business days</span></span>
                </button>
                <button type="button" @click="go(3)" class="flex w-full gap-4 rounded-2xl p-4 text-left transition" :class="s === 3 ? 'bg-white shadow-[0_14px_34px_-18px_rgba(76,29,149,.45)] ring-1 ring-slate-900/5' : 'opacity-60 hover:opacity-100'">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl transition" :class="s === 3 ? 'bg-gradient-to-br from-brand-600 to-violet-600 text-white' : 'bg-brand-50 text-brand-700'"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10l9-6 9 6M5 10v8m4-8v8m6-8v8m4-8v8M3 20h18"/></svg></span>
                    <span class="min-w-0"><span class="block text-lg font-bold text-slate-900"><span class="text-brand-600">04</span> Bank and stay compliant</span><span class="mt-1 block text-sm text-slate-600">Open a US business account and get yearly compliance reminders.</span><span class="mt-2 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">⏱ Ongoing</span></span>
                </button>
            </div>
        </div>
        <div>
            <div class="relative rounded-[2rem] p-5 sm:p-8" style="background:linear-gradient(135deg,#6d2689,#9b3dbd 55%,#e63e66)">
                <div class="relative h-[24rem] rounded-2xl bg-white p-5 shadow-2xl sm:p-6">
                    <div class="absolute inset-0 p-5 sm:p-6" x-show="s === 0" x-transition.opacity.duration.300ms ><p class="text-[11px] font-bold uppercase tracking-widest text-brand-700">Your business</p><div class="mt-4 space-y-2.5"><div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm"><span class="text-slate-500">Company type</span><span class="font-semibold text-slate-900">LLC</span></div><div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm"><span class="text-slate-500">State</span><span class="font-semibold text-slate-900">Wyoming</span></div><div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm"><span class="text-slate-500">Package</span><span class="font-semibold text-slate-900">Starter</span></div><div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm"><span class="text-slate-500">Registered agent</span><span class="font-semibold text-slate-900">Included</span></div></div><div class="mt-5 rounded-xl bg-slate-900 py-3 text-center text-sm font-bold text-white">Continue →</div></div>
                    <div class="absolute inset-0 p-5 sm:p-6" x-show="s === 1" x-transition.opacity.duration.300ms x-cloak><p class="text-[11px] font-bold uppercase tracking-widest text-brand-700">Filing with the state</p><div class="mt-4 flex items-center gap-4"><div class="grid h-20 w-20 shrink-0 place-items-center rounded-full" style="background:conic-gradient(#9b3dbd,#e63e66 62%,#eee4f6 62% 100%)"><div class="grid h-[4.2rem] w-[4.2rem] place-items-center rounded-full bg-white text-sm font-extrabold text-slate-900">62%</div></div><div><p class="font-bold text-slate-900">We are filing your LLC</p><span class="mt-1 inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">Processing</span></div></div><ul class="mt-5 space-y-2.5"><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-500 text-[11px] font-bold text-white">✓</span>Name available</li><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-500 text-[11px] font-bold text-white">✓</span>Documents received</li><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-100"><span class="h-2 w-2 rounded-full bg-amber-500"></span></span>Waiting for state approval</li></ul></div>
                    <div class="absolute inset-0 p-5 sm:p-6" x-show="s === 2" x-transition.opacity.duration.300ms x-cloak><p class="text-[11px] font-bold uppercase tracking-widest text-brand-700">EIN</p><div class="mt-4 rounded-2xl border border-slate-200 p-5"><div class="flex items-center justify-between"><p class="font-bold text-slate-900">IRS EIN confirmation</p><span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">Applied</span></div><div class="mt-4 space-y-2.5"><div class="h-2.5 w-full rounded-full bg-slate-100"></div><div class="h-2.5 w-4/5 rounded-full bg-slate-100"></div><div class="h-2.5 w-3/5 rounded-full bg-slate-100"></div></div></div><ul class="mt-4 space-y-2.5"><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-500 text-[11px] font-bold text-white">✓</span>Application prepared</li><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-100"><span class="h-2 w-2 rounded-full bg-amber-500"></span></span>Waiting for the IRS letter</li></ul></div>
                    <div class="absolute inset-0 p-5 sm:p-6" x-show="s === 3" x-transition.opacity.duration.300ms x-cloak><p class="text-[11px] font-bold uppercase tracking-widest text-brand-700">Bank and compliance</p><ul class="mt-4 space-y-2.5"><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-500 text-[11px] font-bold text-white">✓</span>US business bank account approved</li><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-500 text-[11px] font-bold text-white">✓</span>Registered agent active</li><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-100"><span class="h-2 w-2 rounded-full bg-amber-500"></span></span>Annual report reminder: due in 30 days</li><li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-400"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-100"><span class="h-2 w-2 rounded-full bg-amber-500"></span></span>BOI report reminder</li></ul></div>
                </div>
                <p class="mt-4 text-center text-xs text-white/80">Example screens. Your own dashboard shows the real status.</p>
            </div>
        </div>
    </div>
</section>

{{-- states --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <div class="flex flex-wrap items-end justify-between gap-3"><div><h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Popular states</h2><p class="mt-1 text-sm text-slate-500">Not sure where to register? Compare them side by side.</p></div><a href="{{ route('llc.states') }}" class="text-sm font-semibold text-brand-700 hover:underline">Compare all states →</a></div>
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach($states as $slug => $s)
        <a href="{{ route('llc.state', $slug) }}" class="card group p-5 transition hover:-translate-y-1 hover:shadow-lg"><div class="text-2xl">{{ $s['icon'] }}</div><h3 class="mt-2 font-bold text-slate-900 group-hover:text-brand-700">{{ $s['name'] }}</h3><p class="mt-1 text-xs text-slate-500">{{ $s['tag'] }}</p></a>
        @endforeach
    </div>
</section>

{{-- global --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <div class="card p-6 sm:p-8 text-center">
        <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Built for global founders</h2>
        <p class="mx-auto mt-1 max-w-2xl text-sm text-slate-500">Owners from many countries use a US LLC to sell online, get paid and open a US bank account. A few of the places our clients come from:</p>
        <div class="mt-5 flex flex-wrap justify-center gap-2">@foreach($countries as $c)<span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700">{{ $c }}</span>@endforeach</div>
    </div>
</section>

{{-- resources --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <div class="flex flex-wrap items-end justify-between gap-3"><h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Guides & resources</h2><a href="{{ route('llc.resources') }}" class="text-sm font-semibold text-brand-700 hover:underline">All guides →</a></div>
    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach($articles as $slug => $a)
        <a href="{{ route('llc.article', $slug) }}" class="card group p-5 transition hover:-translate-y-1 hover:shadow-lg"><p class="text-xs text-slate-400">{{ $a['read'] }} read</p><h3 class="mt-1 font-bold leading-snug text-slate-900 group-hover:text-brand-700">{{ $a['title'] }}</h3><p class="mt-2 text-sm text-slate-500">{{ $a['excerpt'] }}</p></a>
        @endforeach
    </div>
</section>

{{-- promises --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <div class="grid gap-4 md:grid-cols-3">
        @foreach([['✅','Clear pricing','Our service fee and the government state fee are always shown separately. No hidden extras at checkout.'],['🛠️','We fix our mistakes','If a filing is rejected because of an error on our side, we correct and resubmit it at no extra cost.'],['🤝','Human support','Live chat and tickets with a real team, plus a free consultation before you order.']] as [$i,$t,$d])
            <div class="card p-6"><div class="text-2xl">{{ $i }}</div><h3 class="mt-2 text-lg font-bold text-slate-900">{{ $t }}</h3><p class="mt-1 text-sm text-slate-600">{{ $d }}</p></div>
        @endforeach
    </div>
</section>

{{-- free tools --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 text-center">Free tools to help you decide</h2>
    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <a href="{{ route('llc.find') }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lg"><div class="text-3xl">🧭</div><h3 class="mt-2 font-bold text-slate-900 group-hover:text-brand-700">Find my plan</h3><p class="mt-1 text-sm text-slate-600">Three questions, and we suggest the right state and services.</p></a>
        <a href="{{ route('llc.calculator') }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lg"><div class="text-3xl">🧮</div><h3 class="mt-2 font-bold text-slate-900 group-hover:text-brand-700">Cost calculator</h3><p class="mt-1 text-sm text-slate-600">See your total today and the yearly state cost.</p></a>
        <a href="{{ route('llc.states') }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lg"><div class="text-3xl">🗺️</div><h3 class="mt-2 font-bold text-slate-900 group-hover:text-brand-700">Compare states</h3><p class="mt-1 text-sm text-slate-600">Wyoming, Delaware, New Mexico, Florida and Texas side by side.</p></a>
    </div>
</section>

{{-- with us vs on your own --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 mt-16">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 text-center">With {{ config('app.name') }} vs on your own</h2>
    <div class="card mt-6 overflow-hidden">
        <table class="w-full text-sm"><thead><tr class="bg-slate-50"><th class="th">&nbsp;</th><th class="th text-brand-700">{{ config('app.name') }}</th><th class="th">On your own</th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach([['State filing and name check','We prepare and file it','You learn each state website'],['EIN for non-US owners','We prepare the IRS application','Paper forms and long waits'],['US registered agent and address','Included or available','Find and pay a separate provider'],['Yearly deadlines','Reminders in your dashboard','Easy to miss, late fees'],['Progress','Live tracking in 7 steps','Wait and wonder'],['Support','Chat, tickets, free consultation','Search forums']] as [$a,$b,$c])
            <tr><td class="td font-semibold text-slate-800">{{ $a }}</td><td class="td text-slate-700">✓ {{ $b }}</td><td class="td text-slate-500">{{ $c }}</td></tr>
        @endforeach
        </tbody></table>
    </div>
</section>

{{-- support --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 mt-16">
    <div class="card flex flex-wrap items-center justify-between gap-4 p-6">
        <div><h2 class="text-xl font-extrabold text-slate-900">Talk to an expert</h2><p class="mt-1 text-sm text-slate-600">Ask anything before you order. We reply within one business day.</p></div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('llc.consult') }}" class="btn-primary">Book a free consultation</a>
            @if(config('llc.whatsapp'))<a href="https://wa.me/{{ config('llc.whatsapp') }}" target="_blank" rel="noopener" class="btn-ghost">WhatsApp us</a>@endif
        </div>
    </div>
</section>

@if($faqs->count())
<section class="max-w-3xl mx-auto px-4 sm:px-6 mt-16">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 text-center">Frequently asked questions</h2>
    <div class="mt-5 space-y-3" x-data="{ o: null }">
        @foreach($faqs as $f)
            <div class="card overflow-hidden">
                <button type="button" @click="o = (o === {{ $f->id }}) ? null : {{ $f->id }}" class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-semibold text-slate-900"><span>{{ $f->question }}</span><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700" x-text="o === {{ $f->id }} ? '−' : '+'"></span></button>
                <div x-show="o === {{ $f->id }}" x-cloak class="px-5 pb-5 text-sm text-slate-600 whitespace-pre-line">{{ $f->answer }}</div>
            </div>
        @endforeach
    </div>
</section>
@endif

<section class="max-w-3xl mx-auto px-4 sm:px-6 mt-16 text-center">
    <p class="text-slate-600">Have a question before you order?</p>
    <div class="mt-3 flex flex-wrap justify-center gap-3"><a href="{{ route('llc.consult') }}" class="btn-primary px-6 py-3">Book a free consultation</a></div>
</section>
<div class="h-16 md:hidden"></div>
@endsection
