@extends('layouts.app')
@section('content')

{{-- Hero: PayySite purple-to-crimson gradient --}}
<section class="relative overflow-hidden text-white" style="background:linear-gradient(to bottom,rgba(248,250,252,0) 0%,rgba(248,250,252,0) 55%,rgba(248,250,252,.08) 65%,rgba(248,250,252,.22) 73%,rgba(248,250,252,.42) 81%,rgba(248,250,252,.68) 89%,rgba(248,250,252,.88) 95%,#f8fafc 100%),radial-gradient(46rem 24rem at 88% 2%,rgba(255,196,206,.42),transparent 66%),radial-gradient(40rem 24rem at 6% 58%,rgba(196,128,255,.30),transparent 66%),radial-gradient(30rem 16rem at 52% 0%,rgba(255,255,255,.12),transparent 70%),linear-gradient(90deg,#6d2689 0%,#9b3dbd 50%,#e63e66 100%)">
    <div class="relative max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-28 sm:pt-20 sm:pb-44 text-center">
        <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-medium backdrop-blur"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>One wallet for every product &amp; service</span>
        @if(\App\Support\Site::isAds())
        <h1 class="mt-5 text-[1.9rem] sm:text-5xl font-extrabold tracking-tight leading-[1.15]">Your #1 partner for <span class="text-amber-200">ad accounts</span> &amp; digital growth</h1>
        <p class="mt-4 text-base sm:text-lg text-white/80 max-w-2xl mx-auto">Facebook &amp; TikTok accounts, Business Manager packages, USA IP and more. Add balance once, buy anything, get it delivered fast.</p>
        @else
        <h1 class="mt-5 text-[1.9rem] sm:text-5xl font-extrabold tracking-tight leading-[1.15]">Your #1 partner for <span class="text-amber-200">ads, digital growth</span> &amp; US business setup</h1>
        <p class="mt-4 text-base sm:text-lg text-white/80 max-w-2xl mx-auto">Business Manager packages, ad accounts, LLC formation, US banking and more. Add balance once, buy anything, get it delivered fast.</p>
        @endif
        <div class="mt-7 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 max-w-xs sm:max-w-none mx-auto">
            <a href="#products" class="btn-light px-6 py-3 justify-center">Browse products</a>
            <a href="{{ route('categories') }}" class="btn-outline-light px-6 py-3 justify-center">All categories</a>
            @auth<a href="{{ route('dashboard') }}" class="btn-outline-light px-6 py-3 justify-center">My dashboard</a>@endauth
        </div>
    </div>
</section>

{{-- Products --}}
<section id="products" class="max-w-7xl mx-auto px-4 sm:px-6 mt-0 relative scroll-mt-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ $activeCat ? 'Category' : 'Our catalog' }}</p>
            <h2 class="mt-1.5 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">{{ $activeCat ? $activeCat->name : 'Products & Services' }}</h2>
            <p class="mt-1.5 text-sm sm:text-base text-slate-500">{{ $activeCat ? 'Everything in this category, ready to order.' : 'Ready-to-use accounts, packages and services, delivered straight to your dashboard.' }} <span class="whitespace-nowrap font-medium text-slate-600">· {{ $products->count() }} {{ \Illuminate\Support\Str::plural('item', $products->count()) }}</span></p>
        </div>
        <div class="flex gap-2 text-sm font-medium overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 sm:flex-wrap pb-1 [scrollbar-width:none]">
            <a href="{{ route('home') }}#products" class="rounded-full px-4 py-2 border whitespace-nowrap shrink-0 {{ ! $activeCat ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">All</a>
            @foreach($cats as $c)
                @continue(($counts[$c->id] ?? 0) === 0)
                <a href="{{ route('home', ['cat' => $c->slug]) }}#products" class="rounded-full px-4 py-2 border whitespace-nowrap shrink-0 {{ $activeCat && $activeCat->id === $c->id ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">{{ $c->icon }} {{ $c->name }}</a>
            @endforeach
        </div>
    </div>

    @if($products->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-14 text-center text-slate-500">Nothing here yet.</div>
    @else
        <div class="mt-6 sm:mt-8 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            @foreach($products as $p)<x-product-card :product="$p"/>@endforeach
        </div>
    @endif
</section>

@endsection
