@extends('layouts.client')
@section('title', 'US eSIM Number — '.config('app.name'))
@section('client')
@php
$selPid = (int) old('product_id', $pre['product'] ?? ($products[0]['id'] ?? 0));
$selPlan = (int) old('plan_id', $pre['plan'] ?? 0);
@endphp
<a href="{{ route('shop.index') }}" class="text-sm font-semibold text-brand-700">← Shop</a>
<h1 class="mt-2 text-2xl font-extrabold tracking-tight">US Mobile Number (eSIM)</h1>
<p class="mt-1 text-sm text-slate-500">Choose a package, choose how many months, then tell us which state and ZIP code you want your number from.</p>
@if($pre['renew'])<p class="mt-3 rounded-xl bg-sky-50 p-3 text-sm text-sky-800">Renewing your number from order <b>{{ $pre['renew'] }}</b>. Your state and ZIP code are filled in below.</p>@endif

@if(count($products) === 0)
<div class="mt-6 card p-8 text-center"><p class="text-lg font-bold">eSIM packages are not available right now</p><p class="mt-1 text-sm text-slate-500">Please contact support and we will help you order your US number.</p><a href="{{ route('tickets.create') }}" class="btn-primary mt-4 inline-flex">Contact support</a></div>
@else
<form id="esimForm" method="POST" action="{{ route('shop.esim.order') }}" class="mt-6 grid gap-6 lg:grid-cols-3">
  @csrf
  @if($pre['renew'])<input type="hidden" name="renew" value="{{ $pre['renew'] }}">@endif
  <div class="space-y-6 lg:col-span-2">

    {{-- STEP 1: package --}}
    <section class="card p-5 sm:p-6">
      <div class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">1</span><h2 class="text-lg font-bold">Select your package</h2></div>
      <div class="mt-4 grid gap-4 md:grid-cols-3">
        @foreach($products as $x)
        <label class="cursor-pointer">
          <input type="radio" name="product_id" value="{{ $x['id'] }}" class="peer sr-only" @checked($selPid === $x['id'])>
          <div class="relative flex h-full flex-col rounded-2xl border-2 border-slate-200 bg-white p-4 transition hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50/60 peer-checked:shadow-md">
            @if($loop->index === 1)<span class="absolute -top-2.5 right-3 rounded-full bg-amber-400 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-amber-950">Popular</span>@endif
            <b class="text-base text-slate-900">{{ $x['title'] }}</b>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $x['short'] }}</p>
            <p class="mt-3 text-xs text-slate-400">Starting from</p>
            <p class="text-2xl font-extrabold tracking-tight text-brand-700">${{ number_format(collect($x['plans'])->min('price'), 2) }}</p>
            <ul class="mt-3 flex-1 space-y-1.5 text-[13px] text-slate-700">@foreach($x['features'] as $f)<li class="flex gap-2"><span class="mt-0.5 text-emerald-600">✓</span><span>{{ $f }}</span></li>@endforeach</ul>
            <span class="mt-4 block rounded-xl bg-slate-100 py-2 text-center text-sm font-semibold text-slate-600">Choose this package</span>
          </div>
        </label>
        @endforeach
      </div>
    </section>

    {{-- STEP 2: how many months --}}
    <section class="card p-5 sm:p-6">
      <div class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">2</span><h2 class="text-lg font-bold">How many months?</h2></div>
      @foreach($products as $x)
      @php($base = collect($x['plans'])->first(fn ($p) => $p['months'] === 1)['price'] ?? null)
      <fieldset class="mt-4 grid gap-3 sm:grid-cols-3" data-plans-for="{{ $x['id'] }}" @if($selPid !== $x['id']) hidden disabled @endif>
        @foreach($x['plans'] as $pl)
        @php($save = $base && $pl['months'] > 1 ? round((1 - $pl['price'] / ($base * $pl['months'])) * 100) : 0)
        <label class="cursor-pointer">
          <input type="radio" name="plan_id" value="{{ $pl['id'] }}" class="peer sr-only" data-label="{{ $pl['label'] }}" data-price="{{ $pl['price'] }}" @checked($selPlan === $pl['id'])>
          <div class="relative rounded-2xl border-2 border-slate-200 bg-white p-4 text-center transition hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50/60 peer-checked:shadow-md">
            @if($save > 0)<span class="absolute -top-2.5 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-emerald-800">Save {{ $save }}%</span>@endif
            <b class="block text-slate-900">{{ $pl['label'] }}</b>
            <span class="mt-1 block text-2xl font-extrabold tracking-tight text-brand-700">${{ number_format($pl['price'], 2) }}</span>
            <span class="block text-xs text-slate-400">${{ number_format($pl['price'] / max(1, $pl['months']), 2) }} per month</span>
          </div>
        </label>
        @endforeach
      </fieldset>
      @endforeach
      <p class="mt-3 text-xs text-slate-400">You can renew again when your plan ends.</p>
    </section>

    {{-- STEP 3: state + ZIP --}}
    <section class="card p-5 sm:p-6">
      <div class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">3</span><h2 class="text-lg font-bold">Where should your number be from?</h2></div>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div><label class="label">State</label>
          <select name="state" required class="input"><option value="">Select state</option>@foreach($states as $s)<option value="{{ $s }}" @selected(old('state', $pre['state']) === $s)>{{ $s }}</option>@endforeach</select></div>
        <div><label class="label">ZIP code you want</label>
          <input name="zip" value="{{ old('zip', $pre['zip']) }}" required inputmode="numeric" maxlength="10" placeholder="e.g. 90210" class="input"></div>
      </div>
      <p class="mt-2 text-xs text-slate-400">We will try to give you a number from this state and ZIP code area. If it is not available our team will contact you.</p>
    </section>

    {{-- STEP 4: pay --}}
    <section class="card p-5 sm:p-6">
      <div class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">4</span><h2 class="text-lg font-bold">Pay with</h2></div>
      <div class="mt-4 grid gap-3 sm:grid-cols-2">
        <label class="cursor-pointer"><input type="radio" name="method" value="wallet" class="peer sr-only" @checked(old('method', 'wallet') === 'wallet')>
          <div class="rounded-2xl border-2 border-slate-200 bg-white p-4 transition hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50/60 peer-checked:shadow-md">
            <b class="text-slate-900">Account balance</b><p class="mt-1 text-sm text-slate-500">Your balance: <b class="text-slate-900">${{ number_format($balance, 2) }}</b></p>
            <p id="lowBalance" class="mt-1 hidden text-xs font-semibold text-rose-600">Not enough balance for this plan. Contact support to add balance, or pay by card.</p></div></label>
        @if($card)
        <label class="cursor-pointer"><input type="radio" name="method" value="card" class="peer sr-only" @checked(old('method') === 'card')>
          <div class="rounded-2xl border-2 border-slate-200 bg-white p-4 transition hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50/60 peer-checked:shadow-md">
            <b class="text-slate-900">Card (Stripe)</b><p class="mt-1 text-sm text-slate-500">Pay securely by credit or debit card.</p></div></label>
        @endif
      </div>
      <p class="mt-3 text-xs text-slate-400">Want to pay by crypto? <button type="submit" name="method" value="more" formnovalidate class="font-semibold text-brand-700 underline">Open all payment options</button></p>
    </section>

    {{-- Compare --}}
    <section class="card overflow-x-auto p-5 sm:p-6">
      <h2 class="text-lg font-bold">Compare packages</h2>
      <table class="mt-3 min-w-full text-sm"><thead><tr class="border-b border-slate-100 text-left text-xs uppercase tracking-wider text-slate-400"><th class="py-2 pr-4">What you get</th><th class="py-2 pr-4">Unlimited Text</th><th class="py-2 pr-4">300 Minutes</th><th class="py-2">Unlimited Minutes</th></tr></thead>
      <tbody class="divide-y divide-slate-100">
        <tr><td class="py-2 pr-4 font-medium">Text, send and receive</td><td class="pr-4">Unlimited</td><td class="pr-4">Unlimited</td><td>Unlimited</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Calling minutes</td><td class="pr-4 text-slate-400">Not included</td><td class="pr-4">300</td><td>Unlimited</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Free calls to 60+ countries</td><td class="pr-4 text-slate-400">No</td><td class="pr-4">Yes, from your 300 minutes</td><td>Yes, up to 1,000 min a month</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Wi-Fi calling and text</td><td class="pr-4">Text only</td><td class="pr-4">Yes</td><td>Yes</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Use abroad</td><td class="pr-4">Yes*</td><td class="pr-4">Yes*</td><td>Yes*</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Months</td><td class="pr-4">1, 6 or 12</td><td class="pr-4">1, 6 or 12</td><td>1, 6 or 12</td></tr>
      </tbody></table>
      <p class="mt-2 text-xs text-slate-400">*Roaming outside the US needs extra credit.</p>
    </section>
  </div>

  {{-- Summary --}}
  <div class="lg:col-span-1">
    <div class="card sticky top-24 p-5 sm:p-6">
      <h2 class="text-lg font-bold">Your order</h2>
      <p id="sumTitle" class="mt-3 font-semibold text-slate-900"></p>
      <p id="sumPlan" class="text-sm text-slate-500"></p>
      <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4"><span class="text-sm text-slate-500">Total</span><b id="sumTotal" class="text-3xl tracking-tight"></b></div>
      @if($errors->any())<p class="mt-3 rounded-lg bg-rose-50 p-2.5 text-sm text-rose-700">{{ $errors->first() }}</p>@endif
      <button id="payBtn" class="btn-primary mt-4 w-full justify-center py-3">Pay now</button>
      <div class="mt-5 border-t border-slate-100 pt-4"><p class="text-sm font-bold">What you get</p><ul id="sumFeatures" class="mt-2 space-y-1.5 text-sm text-slate-700"></ul></div>
      <div class="mt-4 border-t border-slate-100 pt-4"><p class="text-sm font-bold">What happens next</p>
        <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-slate-600"><li>You pay. Your order shows <b>Processing</b>.</li><li>We prepare your number and approve the order.</li><li>Your eSIM details (QR code and activation code) appear on your order page.</li></ol></div>
    </div>
  </div>
</form>

<script>
(function () {
  var products = @json($products);
  var form = document.getElementById('esimForm');
  function currentProduct() {
    var r = form.querySelector('input[name=product_id]:checked');
    return r ? products.filter(function (p) { return String(p.id) === r.value; })[0] : null;
  }
  function refresh() {
    var p = currentProduct();
    if (!p) { var first = form.querySelector('input[name=product_id]'); if (first) { first.checked = true; p = currentProduct(); } }
    if (!p) return;
    form.querySelectorAll('fieldset[data-plans-for]').forEach(function (fs) {
      var on = fs.getAttribute('data-plans-for') === String(p.id);
      fs.hidden = !on; fs.disabled = !on;
    });
    var fs = form.querySelector('fieldset[data-plans-for="' + p.id + '"]');
    var plan = fs.querySelector('input[name=plan_id]:checked');
    if (!plan) { plan = fs.querySelector('input[name=plan_id]'); if (plan) plan.checked = true; }
    document.getElementById('sumTitle').textContent = 'US eSIM Number - ' + p.title;
    document.getElementById('sumPlan').textContent = plan ? plan.getAttribute('data-label') : '';
    var price = plan ? parseFloat(plan.getAttribute('data-price')) : 0;
    document.getElementById('sumTotal').textContent = plan ? '$' + price.toFixed(2) : '';
    document.getElementById('payBtn').textContent = plan ? 'Pay now · $' + price.toFixed(2) : 'Pay now';
    document.getElementById('lowBalance').classList.toggle('hidden', price <= {{ (float) $balance }});
    var ul = document.getElementById('sumFeatures'); ul.innerHTML = '';
    p.features.forEach(function (f) {
      var li = document.createElement('li'); li.className = 'flex gap-2';
      var a = document.createElement('span'); a.className = 'text-emerald-600'; a.textContent = '✓';
      var b = document.createElement('span'); b.textContent = f;
      li.appendChild(a); li.appendChild(b); ul.appendChild(li);
    });
  }
  form.addEventListener('change', function (e) { if (e.target.name === 'product_id' || e.target.name === 'plan_id') refresh(); });
  refresh();
})();
</script>
@endif
@endsection
