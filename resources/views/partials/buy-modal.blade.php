{{-- Final "Confirm your order" popup. Needs Alpine scope: open, qty, max, unit, balance, total (getter), busy.
     $mode = 'card' (own form inside) | 'page' (confirm submits the page form). $showQty bool. --}}
@php($pre = $product->isPreorder())
<template x-teleport="body">
<div x-show="open" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-slate-900/60 p-0 sm:p-4" @keydown.escape.window="open=false" @click.self="open=false">
  <div class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden max-h-[92vh] overflow-y-auto" @click.stop>
    <div class="px-5 py-4 text-white flex items-center justify-between" style="background:linear-gradient(90deg,#47115d,#e63e66)">
      <h3 class="font-bold">Confirm your order</h3>
      <button type="button" @click="open=false" class="h-8 w-8 grid place-items-center rounded-full bg-white/15 hover:bg-white/25" aria-label="Close">✕</button>
    </div>
    @if($mode === 'card')
    <div class="p-5 space-y-4" x-data="{ code:'', applied:false, discount:0, msg:'', ok:false, loading:false,
        clear(){ this.applied=false; this.discount=0; this.msg=''; },
        payable(){ return Math.max(0, parseFloat(total) - this.discount); },
        async apply(){
            if(!this.code.trim()){ return; }
            this.loading=true; this.msg='';
            try{
                const addons=[...document.querySelectorAll('input[name=\'addons[]\']:checked')].map(i=>i.value);
                const r=await fetch(@js(route('coupon.check')),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@js(csrf_token())},body:JSON.stringify({product_id:{{ $product->id }},plan_id:(typeof planId!=='undefined'?planId:null),qty:qty,code:this.code,addons:addons})});
                const j=await r.json();
                if(j.ok){ this.applied=true; this.discount=j.discount; this.ok=true; this.msg=j.message; this.code=j.code; } else { this.applied=false; this.discount=0; this.ok=false; this.msg=j.message||'Could not apply this coupon.'; }
            }catch(e){ this.ok=false; this.msg='Could not check the coupon. Please try again.'; }
            this.loading=false;
        } }" x-init="$watch('qty', () => clear()); if ($data.addons !== undefined) { $watch('addons', () => clear()) } if ($data.planId !== undefined) { $watch('planId', () => clear()) }">
    @else
    <div class="p-5 space-y-4">
    @endif
      <div class="flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50/40 p-3">
        <img src="{{ $product->coverUrl() }}" class="h-14 w-14 rounded-xl object-cover" alt="">
        <div class="min-w-0 flex-1">
          <p class="font-semibold text-slate-900 leading-snug line-clamp-2">{{ $product->title }}</p>
          <p class="text-sm text-slate-500"><span x-show="typeof planName !== 'undefined' && planName" x-text="typeof planName !== 'undefined' ? planName + ' · ' : ''"></span><span x-text="'$' + Number(typeof unit !== 'undefined' ? unit : {{ (float) $product->price }}).toFixed(2)"></span> each @if($pre)<span class="ml-1 rounded-full bg-amber-100 text-amber-700 text-[11px] font-semibold px-2 py-0.5">Pre-order</span>@endif</p>
        </div>
        <span class="text-brand-600 text-lg">✓</span>
      </div>

      @if($showQty)
      <div class="flex items-center justify-between">
        <div><p class="font-semibold text-sm">Quantity</p><p class="text-xs text-slate-500">How many do you want?</p></div>
        <div class="flex items-center rounded-xl border border-slate-200 overflow-hidden">
          <button type="button" @click="qty=Math.max(1,qty-1)" :disabled="qty<=1" class="h-10 w-10 text-xl font-bold hover:bg-slate-50 disabled:opacity-30">−</button>
          <input type="number" min="1" :max="max" x-model.number="qty" @change="qty=Math.min(max,Math.max(1,parseInt(qty)||1))" class="h-10 w-14 text-center font-bold border-x border-slate-200 outline-none [appearance:textfield]">
          <button type="button" @click="qty=Math.min(max,qty+1)" :disabled="qty>=max" class="h-10 w-10 text-xl font-bold hover:bg-slate-50 disabled:opacity-30">+</button>
        </div>
      </div>
      <p class="text-xs text-slate-500 -mt-2" x-show="qty>=max" x-cloak>Maximum <span x-text="max"></span> per order.</p>
      @endif

      <div>
        <div class="flex gap-2">
          <input type="text" x-model="code" :disabled="applied" @keydown.enter.prevent="apply()" placeholder="Coupon code" class="h-11 min-w-0 flex-1 rounded-xl border border-slate-200 px-3 text-sm uppercase tracking-wide outline-none focus:border-brand-500 disabled:bg-slate-50">
          <button type="button" x-show="!applied" @click="apply()" :disabled="loading || !code.trim()" class="h-11 rounded-xl border border-brand-200 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50 disabled:opacity-40"><span x-text="loading ? '...' : 'Apply'"></span></button>
          <button type="button" x-show="applied" x-cloak @click="clear(); code=''" class="h-11 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Remove</button>
        </div>
        <p x-show="msg" x-cloak class="mt-1.5 text-xs" :class="ok ? 'text-emerald-600' : 'text-rose-600'" x-text="msg"></p>
      </div>

      <div class="rounded-2xl bg-slate-50 p-4 space-y-2 text-sm">
        <div class="flex justify-between"><span class="text-slate-500">Wallet balance</span><span class="font-semibold">$<span x-text="balance.toFixed(2)"></span></span></div>
        <div class="flex justify-between" x-show="applied" x-cloak><span class="text-slate-500">Coupon discount</span><span class="font-semibold text-emerald-600">&minus;$<span x-text="discount.toFixed(2)"></span></span></div>
        <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><span class="font-semibold">Total to pay</span><span class="font-extrabold">$<span x-text="payable().toFixed(2)"></span></span></div>
      </div>
      <p x-show="payable() > balance" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-sm text-rose-700">Your balance is not enough. <a href="{{ route('wallet') }}" class="font-semibold underline">Add balance</a> to continue.</p>

      @if($mode === 'card')
      <form method="POST" action="{{ route('checkout', $product) }}" @submit="busy=true">
        @csrf <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="qty" :value="qty"><input type="hidden" name="coupon" :value="applied ? code : ''">
        <div class="grid grid-cols-2 gap-3">
          <button type="button" @click="open=false" class="btn-ghost justify-center py-3 border border-slate-200">Cancel</button>
          <button type="submit" :disabled="busy || payable() > balance" class="btn-primary justify-center py-3 disabled:opacity-40 disabled:cursor-not-allowed">Confirm &amp; pay</button>
        </div>
      </form>
      @else
      <input type="hidden" form="buyForm" name="coupon" :value="applied ? code : ''">
      <div class="grid grid-cols-2 gap-3">
        <button type="button" @click="open=false" class="btn-ghost justify-center py-3 border border-slate-200">Cancel</button>
        <button type="button" @click="confirmed=true; busy=true; $refs.buyForm.requestSubmit()" :disabled="busy || payable() > balance" class="btn-primary justify-center py-3 disabled:opacity-40 disabled:cursor-not-allowed">Confirm &amp; pay</button>
      </div>
      @endif
    </div>
  </div>
</div>
</template>
