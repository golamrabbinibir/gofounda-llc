@props(['product'])
@php
$tone = ['course'=>['bg-sky-50','text-sky-600','bg-sky-100'],'digital'=>['bg-violet-50','text-violet-600','bg-violet-100'],'software'=>['bg-emerald-50','text-emerald-600','bg-emerald-100'],'template'=>['bg-rose-50','text-rose-600','bg-rose-100'],'ebook'=>['bg-amber-50','text-amber-600','bg-amber-100'],'subscription'=>['bg-cyan-50','text-cyan-600','bg-cyan-100'],'service'=>['bg-indigo-50','text-indigo-600','bg-indigo-100'],'llc_package'=>['bg-fuchsia-50','text-fuchsia-600','bg-fuchsia-100']][$product->type] ?? ['bg-slate-50','text-slate-600','bg-slate-100'];
$sc = $product->stockCount();
$pre = $product->isPreorder();
$can = $product->canOrder();
$hasPlans = $product->hasPlans();
$direct = $can && ! $hasPlans && $product->orderFormFields()->isEmpty() && ! $product->ask_state && ! $product->addons()->exists();
$bal = request()->attributes->get('wbal');
if ($bal === null) { $bal = auth()->check() ? (float) app(\App\Services\WalletService::class)->walletFor(auth()->user())->balance : 0.0; request()->attributes->set('wbal', $bal); }
$maxQty = ($sc !== null && ! $pre) ? max(1, min($sc, 20)) : 20;
@endphp
<div x-data="{ open:false, busy:false, qty:1, max:{{ $maxQty }}, unit:{{ (float) $product->price }}, balance:{{ $bal }}, get total(){ return (this.unit*this.qty).toFixed(2) } }" class="group flex flex-col rounded-2xl bg-white border border-slate-200/80 p-2 sm:p-3 transition duration-200 hover:border-slate-300 hover:shadow-lg hover:shadow-slate-200/70">
    <a href="{{ route('products.show', $product) }}" class="relative block aspect-[4/3] overflow-hidden rounded-xl {{ $tone[0] }} grid place-items-center">
        <img src="{{ $product->coverUrl() }}" alt="{{ $product->title }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
        <span class="absolute left-1.5 top-1.5 sm:left-2.5 sm:top-2.5 rounded-full bg-white/95 px-2 sm:px-2.5 py-0.5 sm:py-1 text-[10px] sm:text-[11px] max-w-[92%] truncate font-semibold {{ $tone[1] }} shadow-sm">{{ $product->typeLabel() }}</span>
    </a>
    <div class="flex flex-1 flex-col px-1 sm:px-2 pt-3 sm:pt-4 pb-1 sm:pb-2">
        <a href="{{ route('products.show', $product) }}"><h3 class="text-sm sm:text-base font-semibold text-slate-900 leading-snug line-clamp-3 sm:line-clamp-2 hover:text-brand-700">{{ $product->title }}</h3></a>
        <p class="mt-1 sm:mt-1.5 text-xs sm:text-sm text-slate-500 line-clamp-2 hidden sm:block">{{ $product->short_description }}</p>
        <div class="mt-2 flex-1">
            @if($pre)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] sm:text-xs font-semibold text-amber-700 ring-1 ring-amber-200"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Pre-order</span>
            @elseif(! $can)
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] sm:text-xs font-semibold text-rose-700 ring-1 ring-rose-200"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>Out of stock</span>
            @elseif($sc !== null)
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] sm:text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>In stock: {{ $sc }}</span>
            @endif
        </div>
        <div class="mt-3 leading-none">
            @if($hasPlans)<span class="mr-1 text-xs font-semibold text-slate-400">From</span>@endif<span class="text-base sm:text-lg font-bold text-slate-900">{{ money($product->price) }}</span>
            @if($product->compare_price && ! $hasPlans)<span class="ml-1.5 text-xs text-slate-400 line-through">{{ money($product->compare_price) }}</span>@endif
        </div>
        <div class="mt-3">
            @if(! $can)
                <span class="btn-primary w-full justify-center !py-2 !text-xs sm:!text-sm opacity-40 cursor-not-allowed">Out of stock</span>
            @elseif(! auth()->check())
                <a href="{{ route('login') }}" class="btn-primary w-full justify-center !py-2 !text-xs sm:!text-sm">Buy now</a>
            @elseif($direct)
                <button type="button" @click="open=true" class="btn-primary w-full justify-center !py-2 !text-xs sm:!text-sm">Buy now</button>
                @include('partials.buy-modal', ['product' => $product, 'mode' => 'card', 'showQty' => true])
            @else
                <a href="{{ route('products.show', $product) }}" class="btn-primary w-full justify-center !py-2 !text-xs sm:!text-sm">Buy now</a>
            @endif
        </div>
    </div>
</div>
