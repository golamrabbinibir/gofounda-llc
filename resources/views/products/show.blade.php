@extends('layouts.app')
@section('title', ($product->meta_title ?: $product->title).' — '.config('app.name'))
@section('description', $product->meta_description ?: $product->short_description)
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <nav class="text-sm text-slate-500 mb-6"><a href="{{ route('home') }}" class="hover:underline">Home</a> / <a href="{{ route('products.index') }}" class="hover:underline">Products</a> / <span class="text-slate-800">{{ $product->title }}</span></nav>
    <div class="grid lg:grid-cols-3 gap-8" x-data="{ balance: {{ auth()->check() ? (float) app(\App\Services\WalletService::class)->walletFor(auth()->user())->balance : 0 }}, base: {{ (float)$product->price }}, plans: @js($product->plans->map(fn($pl)=>['id'=>$pl->id,'label'=>$pl->label,'days'=>$pl->days,'price'=>(float)$pl->price])->values()), planId: {{ $product->plans->first()?->id ?? 'null' }}, get unit(){ const p=this.plans.find(x=>x.id==this.planId); return p ? p.price : this.base }, get planName(){ const p=this.plans.find(x=>x.id==this.planId); return p ? p.label : '' }, state: '{{ old('state') }}', fees: @js(config('llc_states')), addons: [], prices: @js($product->addons->pluck('price','id')->map(fn($p)=>(float)$p)), open: false, busy: false, confirmed: false, qty: 1, couponOpen: false, code: '', applied: false, discount: 0, msg: '', ok: false, loading: false,
        clear(){ this.applied=false; this.discount=0; this.msg=''; },
        payable(){ return Math.max(0, parseFloat(this.total) - this.discount); },
        async apply(){
            if(!this.code.trim()){ return; }
            this.loading=true; this.msg='';
            try{
                const r=await fetch(@js(route('coupon.check')),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@js(csrf_token())},body:JSON.stringify({product_id:{{ $product->id }},plan_id:this.planId,qty:this.qty,code:this.code,addons:this.addons})});
                const j=await r.json();
                if(j.ok){ this.applied=true; this.discount=j.discount; this.ok=true; this.msg=j.message; this.code=j.code; } else { this.applied=false; this.discount=0; this.ok=false; this.msg=j.message||'Could not apply this coupon.'; }
            }catch(e){ this.ok=false; this.msg='Could not check the coupon. Please try again.'; }
            this.loading=false;
        }, max: {{ $product->stockCount() !== null && ! $product->isPreorder() ? max(1, min($product->stockCount(), 20)) : 20 }}, get total(){ return ((this.unit + this.addons.reduce((s,id)=>s+(this.prices[id]||0),0)) * this.qty).toFixed(2) } }" x-init="$watch('qty',()=>clear()); $watch('addons',()=>clear()); $watch('planId',()=>clear())">
        <div class="lg:col-span-2 space-y-6">
            <div class="card overflow-hidden">
                <div class="h-64 sm:h-80 bg-gradient-to-br from-brand-500 to-violet-600 grid place-items-center relative">
                    <img src="{{ $product->coverUrl() }}" alt="{{ $product->title }}" class="absolute inset-0 h-full w-full object-cover">
                </div>
                <div class="p-6 sm:p-8">
                    <div class="flex flex-wrap gap-2 text-xs font-semibold"><span class="rounded-full bg-brand-50 text-brand-700 px-3 py-1">{{ $product->typeLabel() }}</span><span class="rounded-full bg-slate-100 text-slate-600 px-3 py-1">{{ $product->category->name }}</span></div>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight">{{ $product->title }}</h1>
                    <p class="mt-2 text-slate-500">{{ $product->short_description }}</p>
                    @if($product->description)<div class="mt-6 prose max-w-none text-slate-700 whitespace-pre-line leading-relaxed">{{ $product->description }}</div>@endif
                </div>
            </div>
            @if($product->features)
            <div class="card p-6 sm:p-8"><h2 class="text-lg font-bold">What's included</h2>
                <ul class="mt-4 grid sm:grid-cols-2 gap-3">@foreach($product->features as $f)<li class="flex gap-2 text-sm"><span class="text-emerald-500">✓</span>{{ $f }}</li>@endforeach</ul></div>
            @endif
        </div>

        <aside>
            <div class="card p-6 lg:sticky lg:top-24">
                <div class="flex items-end gap-2">@if($product->hasPlans())<span class="text-sm text-slate-500 mb-1.5">From</span>@endif<span class="text-4xl font-extrabold">{{ money($product->price) }}</span>@if($product->compare_price && ! $product->hasPlans())<span class="text-slate-400 line-through mb-1">{{ money($product->compare_price) }}</span>@endif</div>
                <dl class="mt-4 space-y-2 text-sm text-slate-600">
                    @if($product->delivery_info)<div class="flex gap-2"><dt>📦</dt><dd>{{ $product->delivery_info }}</dd></div>@endif
                    @if($product->processing_time)<div class="flex gap-2"><dt>⏱</dt><dd>Processing: {{ $product->processing_time }}</dd></div>@endif
                    @if(! $product->isServiceType() && $product->files->count() === 0 && false)@endif
                </dl>

                @php($sc = $product->stockCount())
                @if($sc !== null)
                    <p class="mt-4 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $sc > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $sc > 0 ? 'In stock: '.$sc : 'Out of stock' }}</p>
                @endif
                @if($product->isPreorder())
                    <p class="mt-3 rounded-xl bg-amber-50 text-amber-800 text-sm px-4 py-3">Pre-order: your order stays <b>Pending</b> until we prepare and approve it. Delivery details will appear on your order page.</p>
                @elseif($product->auto_deliver && $product->stockItems()->exists() && $product->inStock())
                    <p class="mt-3 rounded-xl bg-emerald-50 text-emerald-800 text-sm px-4 py-3">⚡ Instant delivery right after payment.</p>
                @endif
                @if($product->collect_info)
                    <p class="mt-3 rounded-xl bg-brand-50 text-brand-800 text-sm px-4 py-3">After you order, we will ask for your details (name, address, mobile, country, website, extra info).</p>
                @endif
                @if(! $product->canOrder())
                    <p class="mt-5 rounded-xl bg-rose-50 text-rose-700 text-sm font-semibold px-4 py-3 text-center">Out of stock</p>
                @else
                <form method="POST" action="{{ route('checkout', $product) }}" id="buyForm" class="mt-5 space-y-4" x-ref="buyForm" @submit="if(!confirmed){ $event.preventDefault(); open=true }"><input type="hidden" name="qty" :value="qty">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    @if($product->hasPlans())
                        <div><p class="label">Choose duration</p>
                        <div class="grid gap-2">
                        @foreach($product->plans as $pl)
                            <label class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3 cursor-pointer transition" :class="planId == {{ $pl->id }} ? 'border-brand-500 bg-brand-50/60 ring-2 ring-brand-500/20' : 'border-slate-200 hover:bg-slate-50'">
                                <span class="flex items-center gap-3"><input type="radio" name="plan_id" value="{{ $pl->id }}" x-model="planId" class="text-brand-600"><span><span class="block font-semibold text-slate-900">{{ $pl->label }}</span>@if($pl->days)<span class="block text-xs text-slate-500">Valid for {{ $pl->days }} {{ \Illuminate\Support\Str::plural('day', $pl->days) }}</span>@endif</span></span>
                                <span class="text-lg font-extrabold text-slate-900">{{ money($pl->price) }}</span>
                            </label>
                        @endforeach
                        </div></div>
                    @endif
                    @if($product->addons->count())
                        <div><p class="label">Additional services</p>
                        @foreach($product->addons as $a)
                            <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3 py-2 mb-2 text-sm cursor-pointer hover:bg-slate-50">
                                <span class="flex items-center gap-2"><input type="checkbox" name="addons[]" value="{{ $a->id }}" x-model="addons" class="rounded text-brand-600"> {{ $a->title }}</span><span class="font-semibold">+{{ money($a->price) }}</span></label>
                        @endforeach</div>
                    @endif
                    @if($product->ask_state)
                        <div><label class="label">State of formation <span class="text-rose-500">*</span></label>
                        <select name="state" x-model="state" required class="input"><option value="">Select a state…</option>@foreach(config('llc_states') as $st => $fee)<option value="{{ $st }}">{{ $st }}</option>@endforeach</select>
                        <p class="mt-1.5 text-xs text-slate-500" x-show="state" x-cloak>State filing fee for <b x-text="state"></b>: <b>$<span x-text="fees[state]"></span></b>. You do not pay it now. After you place your order, a pay option for the state fee appears on your order page, then we continue.</p></div>
                    @endif
                    @auth
                        @foreach($product->orderFormFields() as $f)
                            <div><label class="label">{{ $f->label }} @if($f->is_required)<span class="text-rose-500">*</span>@endif</label>
                            @if($f->type==='textarea')<textarea name="form[{{ $f->name }}]" rows="3" class="input" @required($f->is_required)>{{ old('form.'.$f->name) }}</textarea>
                            @elseif($f->type==='select')<select name="form[{{ $f->name }}]" class="input" @required($f->is_required)><option value="">Select…</option>@foreach($f->options ?? [] as $o)<option @selected(old('form.'.$f->name)===$o)>{{ $o }}</option>@endforeach</select>
                            @else<input type="{{ in_array($f->type,['email','number'])?$f->type:'text' }}" name="form[{{ $f->name }}]" value="{{ old('form.'.$f->name) }}" class="input" @required($f->is_required)>@endif</div>
                        @endforeach
                    @endauth
                    @auth
                    <div>
                        <button type="button" @click="couponOpen=!couponOpen" class="flex w-full items-center justify-between text-sm font-semibold text-brand-700 hover:text-brand-800">
                            <span>Have a coupon code?</span><span class="text-lg leading-none" x-text="couponOpen ? '−' : '+'"></span>
                        </button>
                        <div x-show="couponOpen || applied" x-cloak class="mt-2">
                        <div class="flex gap-2">
                            <input type="text" x-model="code" :disabled="applied" @keydown.enter.prevent="apply()" placeholder="Enter coupon code" class="input uppercase tracking-wide flex-1 min-w-0">
                            <button type="button" x-show="!applied" @click="apply()" :disabled="loading || !code.trim()" class="rounded-xl border border-brand-200 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50 disabled:opacity-40"><span x-text="loading ? '...' : 'Apply'"></span></button>
                            <button type="button" x-show="applied" x-cloak @click="clear(); code=''" class="rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Remove</button>
                        </div>
                        <p x-show="msg" x-cloak class="mt-1.5 text-xs" :class="ok ? 'text-emerald-600' : 'text-rose-600'" x-text="msg"></p>
                        </div>
                    </div>
                    @else
                    <div>
                        <button type="button" @click="couponOpen=!couponOpen" class="flex w-full items-center justify-between text-sm font-semibold text-brand-700 hover:text-brand-800">
                            <span>Have a coupon code?</span><span class="text-lg leading-none" x-text="couponOpen ? '−' : '+'"></span>
                        </button>
                        <div x-show="couponOpen || applied" x-cloak class="mt-2">
                        <div class="flex gap-2">
                            <input type="text" x-model="code" @keydown.enter.prevent="window.location='{{ route('login') }}'" placeholder="Enter coupon code" class="input uppercase tracking-wide flex-1 min-w-0">
                            <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl border border-brand-200 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50">Apply</a>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500"><a href="{{ route('login') }}" class="font-semibold text-brand-700 underline">Sign in</a> to apply your coupon code.</p>
                        </div>
                    </div>
                    @endauth
                    <div class="border-t border-slate-100 pt-4 space-y-1">
                        <div class="flex items-center justify-between text-sm" x-show="applied" x-cloak><span class="text-slate-500">Coupon discount</span><span class="font-semibold text-emerald-600">&minus;$<span x-text="discount.toFixed(2)"></span></span></div>
                        <div class="flex items-center justify-between"><span class="text-sm text-slate-500">Total</span><span class="text-2xl font-extrabold">$<span x-text="payable().toFixed(2)"></span></span></div>
                    </div>
                    @auth
                        <p x-show="payable() > balance" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-sm text-rose-700">Your balance is not enough for this total. <a href="{{ route('wallet') }}" class="font-semibold underline">Add balance</a> to continue.</p>
                        <button type="submit" :disabled="payable() > balance" class="btn-primary w-full justify-center py-3 disabled:opacity-40 disabled:cursor-not-allowed">Buy now</button>
                        @include('partials.buy-modal', ['product' => $product, 'mode' => 'page', 'showQty' => ! $product->ask_state && $product->type !== 'llc_package'])
                        <p class="text-xs text-center text-slate-500">Wallet: {{ money(app(\App\Services\WalletService::class)->walletFor(auth()->user())->balance) }} · <a href="{{ route('wallet') }}" class="text-brand-600 font-semibold">Add balance</a></p>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary w-full justify-center py-3">Buy now — sign in to continue</a>
                    @endauth
                </form>
                @endif
            </div>
        </aside>
    </div>

    @if($product->type === 'llc_package')
        <div class="mt-10">@include('partials.llc-recommended')</div>
    @endif

    @if($related->count())
    <section class="mt-16"><h2 class="text-xl font-bold mb-5">You may also like</h2><div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">@foreach($related as $p)<x-product-card :product="$p"/>@endforeach</div></section>
    @endif
</div>
@endsection
