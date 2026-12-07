@extends('layouts.app')
@section('title', 'US Business Bank Account — '.config('app.name'))
@section('description', 'Open a US business bank account online. We guide the application and set up your account and debit card.')
@section('hide_footer_cta', '1')
@section('content')

<section class="relative overflow-hidden text-white" style="background:linear-gradient(to bottom,rgba(248,250,252,0) 0%,rgba(248,250,252,0) 55%,rgba(248,250,252,.08) 65%,rgba(248,250,252,.22) 73%,rgba(248,250,252,.42) 81%,rgba(248,250,252,.68) 89%,rgba(248,250,252,.88) 95%,#f8fafc 100%),radial-gradient(46rem 24rem at 88% 2%,rgba(255,196,206,.42),transparent 66%),radial-gradient(40rem 24rem at 6% 58%,rgba(196,128,255,.30),transparent 66%),radial-gradient(30rem 16rem at 52% 0%,rgba(255,255,255,.12),transparent 70%),linear-gradient(90deg,#6d2689 0%,#9b3dbd 50%,#e63e66 100%)">
    <div class="relative max-w-3xl mx-auto px-4 sm:px-6 pt-12 pb-28 sm:pt-20 sm:pb-44 text-center">
        <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-medium backdrop-blur">🏦 US banking for your business</span>
        <h1 class="mt-5 text-[1.9rem] sm:text-5xl font-extrabold tracking-tight leading-[1.15]">Open a <span class="text-amber-200">US business bank account</span> online</h1>
        <p class="mt-4 text-base sm:text-lg text-white/85 max-w-2xl mx-auto">We guide your application step by step and set up your account and debit card, so you can receive payments from anywhere.</p>
        <div class="mt-7 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 max-w-xs sm:max-w-none mx-auto">
            <a href="#packages" class="btn-light px-6 py-3 justify-center">See bank packages</a>
            <a href="{{ route('llc') }}" class="btn-outline-light px-6 py-3 justify-center">Need an LLC first?</a>
        </div>
    </div>
</section>


<section id="packages" class="max-w-7xl mx-auto px-4 sm:px-6 mt-16 relative scroll-mt-14">
    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Bank account packages</h2>
    <p class="mt-1 text-slate-500">Choose a package. After you order, we ask for your business details on your order page.</p>
    @if($packages->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-14 text-center text-slate-500">Bank packages are coming soon.</div>
    @else
        @include('partials.pricing-cards', ['packages' => $packages, 'tabs' => ['Account Opening', 'Most Popular', 'Complete Setup', 'Experts on Deck']])
    @endif
</section>

@if($extras->count())
<section id="more" class="max-w-7xl mx-auto px-4 sm:px-6 mt-16 scroll-mt-20">
    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Stripe &amp; tax services</h2>
    <p class="mt-1.5 text-sm sm:text-base text-slate-500">Set up Stripe for your US business and get help with tax services.</p>
    @include('partials.pricing-cards', ['packages' => $extras, 'tabs' => ['Stripe Setup', 'Tax Services'], 'noHot' => true])
</section>
@endif

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-16">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">How it works</h2>
    <div class="mt-6 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([['1','Choose a package','Pick account opening, or account + debit card setup.'],['2','Pay from your wallet','Add balance once, then pay securely. Your order starts right away.'],['3','Send your details','Fill in the short form on your order page. Never send passwords.'],['4','Get your account','We guide and complete the setup, then share the next steps on your order page.']] as [$n,$t,$d])
            <div class="card p-5"><span class="grid h-9 w-9 place-items-center rounded-full bg-brand-50 font-extrabold text-brand-700">{{ $n }}</span><h3 class="mt-3 font-bold text-slate-900">{{ $t }}</h3><p class="mt-1 text-sm text-slate-500">{{ $d }}</p></div>
        @endforeach
    </div>
</section>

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
