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
  x-init="if (!chosen) plan = p.plans[0].id" >
  @csrf
  <input type="hidden" name="product_id" :value="pid"><input type="hidden" name="plan_id" :value="plan">
  @if($pre['renew'])<input type="hidden" name="renew" value="{{ $pre['renew'] }}">@endif
  <div class="space-y-6 lg:col-span-2">
    <div class="card p-5">
      <h2 class="font-bold">1. Choose your plan</h2>
      <p class="mt-1 text-sm text-slate-500">All plans give you a US number you can use anywhere in the world.</p>
      <div class="mt-4 grid gap-4 md:grid-cols-3">
        @foreach($products as $x)
        <button type="button" @click="pick({{ $x['id'] }})" :class="pid === {{ $x['id'] }} ? 'border-brand-600 bg-brand-50 ring-2 ring-brand-200' : 'border-slate-200 bg-white hover:bg-slate-50'" class="flex flex-col rounded-2xl border p-4 text-left transition">
          <span class="flex items-center justify-between gap-2"><b class="text-base text-slate-900">{{ $x['title'] }}</b><span class="grid h-5 w-5 place-items-center rounded-full border text-[11px]" :class="pid === {{ $x['id'] }} ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-300 text-transparent'">✓</span></span>
          <span class="mt-1 text-xs text-slate-500">{{ $x['short'] }}</span>
          <span class="mt-3 text-xs text-slate-400">from</span><b class="text-lg text-brand-700">${{ number_format(collect($x['plans'])->min('price'), 2) }}</b>
          <ul class="mt-3 space-y-1.5 text-sm text-slate-700">@foreach($x['features'] as $f)<li class="flex gap-2"><span class="text-emerald-600">✓</span><span>{{ $f }}</span></li>@endforeach</ul>
        </button>
        @endforeach
      </div>
    </div>
    <div class="card overflow-x-auto p-5">
      <h2 class="font-bold">Compare plans</h2>
      <table class="mt-3 min-w-full text-sm"><thead><tr class="border-b border-slate-100 text-left text-xs uppercase tracking-wider text-slate-400"><th class="py-2 pr-4">What you get</th><th class="py-2 pr-4">Unlimited Text</th><th class="py-2 pr-4">300 Minutes</th><th class="py-2">Unlimited Minutes</th></tr></thead>
      <tbody class="divide-y divide-slate-100">
        <tr><td class="py-2 pr-4 font-medium">Text, send and receive</td><td class="pr-4">Unlimited</td><td class="pr-4">Unlimited</td><td>Unlimited</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Calling minutes</td><td class="pr-4 text-slate-400">Not included</td><td class="pr-4">300</td><td>Unlimited</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Free calls to 60+ countries</td><td class="pr-4 text-slate-400">No</td><td class="pr-4">Yes, from your 300 minutes</td><td>Yes, up to 1,000 min a month</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Wi-Fi calling and text</td><td class="pr-4">Text only</td><td class="pr-4">Yes</td><td>Yes</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Use abroad</td><td class="pr-4">Yes*</td><td class="pr-4">Yes*</td><td>Yes*</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Renewable</td><td class="pr-4">1 month, 6 months, 1 year</td><td class="pr-4">1 month, 6 months, 1 year</td><td>1 month, 6 months, 1 year</td></tr>
      </tbody></table>
      <p class="mt-2 text-xs text-slate-400">*Roaming outside the US needs extra credit.</p>
    </div>
    <div class="card p-5">
      <h2 class="font-bold">2. How long do you need it?</h2>
      @foreach($products as $x)
      <div class="mt-3 grid gap-3 sm:grid-cols-3" x-show="pid === {{ $x['id'] }}">
        @foreach($x['plans'] as $pl)
        <button type="button" @click="plan = {{ $pl['id'] }}" :class="plan === {{ $pl['id'] }} ? 'border-brand-600 bg-brand-50 ring-2 ring-brand-200' : 'border-slate-200 bg-white hover:bg-slate-50'" class="rounded-2xl border p-4 text-left transition">
          <b class="block text-slate-900">{{ $pl['label'] }}</b>
          <span class="mt-1 block text-lg font-extrabold text-brand-700">${{ number_format($pl['price'], 2) }}</span>
        </button>
        @endforeach
      </div>
      @endforeach
      <p class="mt-3 text-xs text-slate-400">You can renew 1 month, 6 months or 1 year plans again when they end.</p>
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
      <div class="mt-5 border-t border-slate-100 pt-4"><p class="text-sm font-bold">What you get</p>
        <ul class="mt-2 space-y-1.5 text-sm text-slate-700"><template x-for="f in p.features" :key="f"><li class="flex gap-2"><span class="text-emerald-600">✓</span><span x-text="f"></span></li></template></ul></div>
      <div class="mt-4 border-t border-slate-100 pt-4"><p class="text-sm font-bold">What happens next</p>
        <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-slate-600"><li>You pay. Your order shows <b>Processing</b>.</li><li>We prepare your number and approve the order.</li><li>Your eSIM details (QR code and activation code) appear on your order page.</li></ol></div>
    </div>
  </div>
</form>
@endsection
