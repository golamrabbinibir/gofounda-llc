@extends('layouts.app')
@section('hide_footer_cta', '1')
@section('title', 'LLC Formation in the USA — '.config('app.name'))
@section('description', 'Form your US LLC online. Choose your state, pay from your wallet, and we handle the filing, EIN and compliance.')
@section('content')

<section class="relative overflow-hidden text-white" style="background:linear-gradient(to bottom,rgba(248,250,252,0) 0%,rgba(248,250,252,0) 55%,rgba(248,250,252,.08) 65%,rgba(248,250,252,.22) 73%,rgba(248,250,252,.42) 81%,rgba(248,250,252,.68) 89%,rgba(248,250,252,.88) 95%,#f8fafc 100%),radial-gradient(46rem 24rem at 88% 2%,rgba(255,196,206,.42),transparent 66%),radial-gradient(40rem 24rem at 6% 58%,rgba(196,128,255,.30),transparent 66%),radial-gradient(30rem 16rem at 52% 0%,rgba(255,255,255,.12),transparent 70%),linear-gradient(90deg,#6d2689 0%,#9b3dbd 50%,#e63e66 100%)">
    <div class="relative max-w-3xl mx-auto px-4 sm:px-6 pt-12 pb-28 sm:pt-20 sm:pb-44 text-center">
        <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-medium backdrop-blur">🇺🇸 USA company formation</span>
        <h1 class="mt-5 text-[1.9rem] sm:text-5xl font-extrabold tracking-tight leading-[1.15]">Form your <span class="text-amber-200">US LLC</span> online, from anywhere</h1>
        <p class="mt-4 text-base sm:text-lg text-white/85 max-w-2xl mx-auto">Pick your state and package. We prepare and file everything, then deliver your documents to your dashboard. No US visit needed.</p>
        <div class="mt-7 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 max-w-xs sm:max-w-none mx-auto">
            <a href="#packages" class="btn-light px-6 py-3 justify-center">See LLC packages</a>
            <a href="#fees" class="btn-outline-light px-6 py-3 justify-center">State filing fees</a>
        </div>
    </div>
</section>

<section id="packages" class="max-w-7xl mx-auto px-4 sm:px-6 mt-0 relative scroll-mt-14">
    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">LLC packages</h2>
    <p class="mt-1 text-slate-500">Choose a package, then pick the state when you order. The state's filing fee is added to your total.</p>
    @if($packages->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-14 text-center text-slate-500">LLC packages are coming soon.</div>
    @else
        @include('partials.pricing-cards', ['packages' => $packages])
    @endif
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">How we process your LLC</h2>
    <p class="mt-1 text-sm text-slate-500">After you order, you can follow every step live from your dashboard.</p>
    <div class="card mt-6 p-5 sm:p-7">@include('partials.llc-tracker', ['step' => 0])</div>
    <div class="mt-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([['🔒','Secure & private','Your documents are shared only through your dashboard.'],['⚡','Fast filing','Most states approve in a few business days.'],['📄','Documents delivered','Articles, EIN letter and operating agreement, all online.'],['💬','Real support','Live chat with our team at every step.']] as [$i,$t,$d])
            <div class="card p-5"><div class="text-2xl">{{ $i }}</div><h3 class="mt-2 font-bold text-slate-900">{{ $t }}</h3><p class="mt-1 text-sm text-slate-500">{{ $d }}</p></div>
        @endforeach
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">How it works</h2>
    <div class="mt-6 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([['1','Choose a package','Pick the LLC package and the state you want to register in.'],['2','Pay from your wallet','Add balance once, then pay securely. Your order starts right away.'],['3','Send your details','Fill in the short form on your order page. Never send passwords.'],['4','Get your documents','We file your LLC and upload the documents to your order page.']] as [$n,$t,$d])
            <div class="card p-5"><span class="grid h-9 w-9 place-items-center rounded-full bg-brand-50 font-extrabold text-brand-700">{{ $n }}</span><h3 class="mt-3 font-bold text-slate-900">{{ $t }}</h3><p class="mt-1 text-sm text-slate-500">{{ $d }}</p></div>
        @endforeach
    </div>
</section>

<section id="fees" class="max-w-7xl mx-auto px-4 sm:px-6 mt-16 scroll-mt-20" x-data="{ q:'' }">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h2 class="text-2xl font-extrabold tracking-tight text-slate-900">State filing fees</h2><p class="mt-1 text-sm text-slate-500">Government fee only, paid to the state. Fees can change, we confirm before filing.</p></div>
        <input x-model="q" type="search" placeholder="Search a state…" class="input !w-full sm:!w-64">
    </div>
    <div class="mt-5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
        @foreach($states as $name => $fee)
            <div x-show="'{{ strtolower($name) }}'.includes(q.toLowerCase())" class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm"><span class="font-medium text-slate-800">{{ $name }}</span><span class="font-bold text-slate-900">${{ number_format($fee) }}</span></div>
        @endforeach
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">@include('partials.llc-recommended')</section>

@if($faqs->count())
<section class="max-w-3xl mx-auto px-4 sm:px-6 mt-16">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Questions</h2>
    <div class="mt-5 space-y-3" x-data="{ o: null }">
        @foreach($faqs as $f)
            <div class="card overflow-hidden">
                <button type="button" @click="o = (o === {{ $f->id }}) ? null : {{ $f->id }}" class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-semibold text-slate-900">
                    <span>{{ $f->question }}</span>
                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700" x-text="o === {{ $f->id }} ? '−' : '+'"></span>
                </button>
                <div class="grid transition-[grid-template-rows] duration-300 ease-out" :style="o === {{ $f->id }} ? 'grid-template-rows:1fr' : 'grid-template-rows:0fr'"><div class="overflow-hidden"><div class="px-5 pb-5 text-sm text-slate-600 whitespace-pre-line">{{ $f->answer }}</div></div></div>
            </div>
        @endforeach
    </div>
</section>
@endif

@endsection
