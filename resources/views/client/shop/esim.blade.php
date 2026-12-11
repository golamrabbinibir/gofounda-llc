@extends('layouts.client')
@section('title', 'US eSIM Number — '.config('app.name'))
@section('client')
<a href="{{ route('shop.index') }}" class="text-sm font-semibold text-brand-700">← Shop</a>
<h1 class="mt-2 text-2xl font-extrabold tracking-tight">US Mobile Number (eSIM)</h1>
<p class="mt-1 text-sm text-slate-500">Pick a plan, how long you need it, and which state and ZIP code you want your number from. You can use it internationally and renew it any time.</p>
@if($pre['renew'])<p class="mt-3 rounded-xl bg-sky-50 p-3 text-sm text-sky-800">Renewing your number from order <b>{{ $pre['renew'] }}</b>. Your state and ZIP code are filled in below.</p>@endif

<form method="POST" action="{{ route('shop.esim.order') }}" class="mt-6 grid gap-6 lg:grid-cols-3"
  x-data="{ products: @js($products), pid: {{ (int) old('product_id', $pre['product']) }}, plan: {{ (int) old('plan_id', $pre['plan'] ?? 0) }},
    get p() { return this.products.find(x => x.id === this.pid) || this.products[0]; },
    get chosen() { return this.p.plans.find(x => x.id === this.plan); },
    pick(id) { this.pid = id; if (!this.p.plans.find(x => x.id === this.plan)) this.plan = this.p.plans[0].id; } }"
  x-init="if (!chosen) plan = p.plans[0].id">
  @csrf
  <input type="hidden" name="product_id" :value="pid"><input type="hidden" name="plan_id" :value="plan">
  @if($pre['renew'])<input type="hidden" name="renew" value="{{ $pre['renew'] }}">@endif
  <div class="space-y-6 lg:col-span-2">
    <div class="card p-5">
      <h2 class="font-bold">1. Choose your plan</h2>
      <div class="mt-3 grid gap-3 sm:grid-cols-3">
        <template x-for="x in products" :key="x.id">
          <button type="button" @click="pick(x.id)" :class="pid === x.id ? 'border-brand-600 bg-brand-50 ring-2 ring-brand-200' : 'border-slate-200 bg-white hover:bg-slate-50'" class="rounded-2xl border p-4 text-left transition">
            <b class="block text-slate-900" x-text="x.title"></b>
            <span class="mt-1 block text-xs text-slate-500" x-text="x.short"></span>
          </button>
        </template>
      </div>
      <ul class="mt-4 space-y-1.5 text-sm text-slate-700"><template x-for="f in p.features" :key="f"><li class="flex gap-2"><span class="text-emerald-600">✓</span><span x-text="f"></span></li></template></ul>
    </div>
    <div class="card p-5">
      <h2 class="font-bold">2. How long do you need it?</h2>
      <div class="mt-3 grid gap-3 sm:grid-cols-3">
        <template x-for="pl in p.plans" :key="pl.id">
          <button type="button" @click="plan = pl.id" :class="plan === pl.id ? 'border-brand-600 bg-brand-50 ring-2 ring-brand-200' : 'border-slate-200 bg-white hover:bg-slate-50'" class="rounded-2xl border p-4 text-left transition">
            <b class="block text-slate-900" x-text="pl.label"></b>
            <span class="mt-1 block text-lg font-extrabold text-brand-700" x-text="'$' + pl.price.toFixed(2)"></span>
          </button>
        </template>
      </div>
      <p class="mt-2 text-xs text-slate-400">You can renew 1 month, 6 months or 1 year plans again when they end.</p>
    </div>
    <div class="card p-5">
      <h2 class="font-bold">3. Where should your number be from?</h2>
      <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <div><label class="label">State</label>
          <select name="state" required class="input"><option value="">Select state</option>@foreach($states as $s)<option value="{{ $s }}" @selected(old('state', $pre['state']) === $s)>{{ $s }}</option>@endforeach</select></div>
        <div><label class="label">ZIP code you want</label>
          <input name="zip" value="{{ old('zip', $pre['zip']) }}" required inputmode="numeric" maxlength="10" placeholder="e.g. 90210" class="input"></div>
      </div>
      <p class="mt-2 text-xs text-slate-400">We will try to give you a number from this state and ZIP code area. If it is not available our team will contact you.</p>
    </div>
  </div>

  <div class="lg:col-span-1">
    <div class="card sticky top-24 p-5">
      <h2 class="font-bold">Your order</h2>
      <p class="mt-3 text-sm font-semibold text-slate-900" x-text="'US eSIM Number - ' + p.title"></p>
      <p class="text-sm text-slate-500" x-text="chosen ? chosen.label : ''"></p>
      <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4"><span class="text-sm text-slate-500">Total</span><b class="text-2xl" x-text="chosen ? '$' + chosen.price.toFixed(2) : ''"></b></div>
      @if($errors->any())<p class="mt-3 rounded-lg bg-rose-50 p-2.5 text-sm text-rose-700">{{ $errors->first() }}</p>@endif
      <button class="btn-primary mt-4 w-full justify-center py-3">Continue to payment</button>
      <p class="mt-3 text-xs text-slate-400">After payment your order shows as <b>Processing</b>. We prepare your eSIM and approve it, then the details appear on your order page.</p>
    </div>
  </div>
</form>
@endsection
