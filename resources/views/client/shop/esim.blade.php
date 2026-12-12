@extends('layouts.client')
@section('title', 'US eSIM Number — '.config('app.name'))
@section('client')
@php
$selPid = (int) old('product_id', $pre['product'] ?? ($products[0]['id'] ?? 0));
$selPlan = (int) old('plan_id', $pre['plan'] ?? 0);
@endphp
<a href="{{ route('shop.index') }}" class="text-sm font-semibold text-brand-700">← Shop</a>
<h1 class="mt-2 text-2xl font-extrabold tracking-tight">US Mobile Number (eSIM)</h1>
<p class="mt-1 text-sm text-slate-500">Pick a package, choose the months and your state, then pay. A one-time number fee and your state tax are added. It takes about a minute.</p>
@if($pre['renew'])<p class="mt-3 rounded-xl bg-sky-50 p-3 text-sm text-sky-800">Renewing your number from order <b>{{ $pre['renew'] }}</b>. Your state and ZIP code are filled in below.</p>@endif

@if(count($products) === 0)
<div class="mt-6 card p-8 text-center"><p class="text-lg font-bold">eSIM packages are not available right now</p><p class="mt-1 text-sm text-slate-500">Please contact support and we will help you order your US number.</p><a href="{{ route('tickets.create') }}" class="btn-primary mt-4 inline-flex">Contact support</a></div>
@else
@php($startPage = $errors->any() ? (old('method') ? 3 : 2) : 1)
<form id="esimForm" method="POST" action="{{ route('shop.esim.order') }}" class="mt-6" data-start="{{ $startPage }}">
  @csrf
  @if($pre['renew'])<input type="hidden" name="renew" value="{{ $pre['renew'] }}">@endif

  {{-- progress --}}
  <ol class="mx-auto flex max-w-xl items-center gap-2 text-xs font-bold sm:text-sm" id="progress">
    @foreach(['Package','Details','Payment'] as $i => $label)
    <li class="flex flex-1 items-center gap-2" data-dot="{{ $i + 1 }}"><span class="dot grid h-8 w-8 shrink-0 place-items-center rounded-full bg-slate-200 text-slate-500">{{ $i + 1 }}</span><span class="lbl text-slate-400">{{ $label }}</span>@if($i < 2)<span class="h-0.5 flex-1 rounded bg-slate-200"></span>@endif</li>
    @endforeach
  </ol>

  <div class="mt-6 grid gap-6 lg:grid-cols-3">
  <div class="lg:col-span-2">

    {{-- PAGE 1: package --}}
    <section data-page="1">
      <h2 class="text-xl font-extrabold tracking-tight">Choose your package</h2>
      <p class="mt-1 text-sm text-slate-500">Both packages include unlimited text and free calls to 60+ countries.</p>
      <div class="mt-5 grid gap-5 sm:grid-cols-2">
        @foreach($products as $x)
        @php($pop = $loop->last)
        <label class="cursor-pointer">
          <input type="radio" name="product_id" value="{{ $x['id'] }}" class="peer sr-only" @checked($selPid === $x['id'])>
          <div class="relative flex h-full flex-col overflow-hidden rounded-3xl border-2 border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg peer-checked:border-brand-600 peer-checked:shadow-xl peer-checked:ring-4 peer-checked:ring-brand-600/10">
            @if($pop)<span class="absolute right-4 top-4 rounded-full bg-amber-400 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-amber-950">Best value</span>@endif
            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-50 text-xl text-brand-700">{{ $pop ? '∞' : '☎' }}</span>
            <b class="mt-4 text-xl text-slate-900">{{ $x['title'] }}</b>
            <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $x['short'] }}</p>
            <p class="mt-5 text-xs uppercase tracking-wider text-slate-400">Starting from</p>
            <p class="text-4xl font-extrabold tracking-tight text-slate-900">${{ number_format(collect($x['plans'])->min('price'), 2) }}<span class="text-base font-semibold text-slate-400"> / month</span></p>
            <ul class="mt-5 flex-1 space-y-2.5 text-sm text-slate-700">@foreach($x['features'] as $f)<li class="flex gap-2.5"><span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-700">✓</span><span>{{ $f }}</span></li>@endforeach</ul>
            <span class="pick mt-6 block rounded-2xl bg-slate-100 py-3 text-center text-sm font-bold text-slate-600">Select this package</span>
          </div>
        </label>
        @endforeach
      </div>
      <div class="mt-6 flex justify-end"><button type="button" data-next class="btn-primary px-8 py-3">Next →</button></div>
    </section>

    {{-- PAGE 2: months, state, ZIP --}}
    <section data-page="2" hidden>
      <h2 class="text-xl font-extrabold tracking-tight">How long, and where?</h2>
      <div class="card mt-4 p-5 sm:p-6">
        <h3 class="font-bold">How many months?</h3>
        @foreach($products as $x)
        @php($base = collect($x['plans'])->first(fn ($p) => $p['months'] === 1)['price'] ?? null)
        <fieldset class="mt-4 grid gap-3 sm:grid-cols-3 @if($selPid !== $x['id']) hidden @endif" data-plans-for="{{ $x['id'] }}" @if($selPid !== $x['id']) hidden disabled @endif>
          @foreach($x['plans'] as $pl)
          @php($save = $base && $pl['months'] > 1 ? round((1 - $pl['price'] / ($base * $pl['months'])) * 100) : 0)
          <label class="cursor-pointer">
            <input type="radio" name="plan_id" value="{{ $pl['id'] }}" class="peer sr-only" data-label="{{ $pl['label'] }}" data-price="{{ $pl['price'] }}" data-months="{{ $pl['months'] }}" @checked($selPlan === $pl['id'])>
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
      </div>
      <div class="card mt-4 p-5 sm:p-6">
        <h3 class="font-bold">Where should your number be from?</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
          <div><label class="label">State</label>
            <select name="state" class="input"><option value="">Select state</option>@foreach($states as $s)<option value="{{ $s }}" @selected(old('state', $pre['state']) === $s)>{{ $s }}</option>@endforeach</select></div>
          <div><label class="label">ZIP code you want</label>
            <input name="zip" value="{{ old('zip', $pre['zip']) }}" inputmode="numeric" maxlength="10" placeholder="e.g. 90210" class="input"></div>
        </div>
        <p id="p2err" class="mt-3 hidden rounded-lg bg-rose-50 p-2.5 text-sm text-rose-700"></p>
        <p class="mt-2 text-xs text-slate-400">We will try to give you a number from this state and ZIP code area. If it is not available our team will contact you.</p>
      </div>
      <div class="mt-6 flex justify-between"><button type="button" data-back class="btn-outline px-6 py-3">← Back</button><button type="button" data-next class="btn-primary px-8 py-3">Next →</button></div>
    </section>

    {{-- PAGE 3: payment --}}
    <section data-page="3" hidden>
      <h2 class="text-xl font-extrabold tracking-tight">Payment</h2>
      <div class="card mt-4 p-5 sm:p-6">
        <h3 class="font-bold">Pay with</h3>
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
        <p class="mt-3 text-xs text-slate-400">Want to pay by crypto? <button type="submit" name="method" value="more" formnovalidate class="font-semibold text-brand-700 underline">Open all payment options</button> (no auto-renew with crypto)</p>
      </div>
      <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
        <label class="flex cursor-pointer items-start gap-3"><input type="checkbox" name="auto_renew" value="1" class="mt-1 h-5 w-5 rounded border-emerald-400 text-brand-700" checked>
          <span><b class="block text-emerald-900">Auto-renew my number</b>
          <span id="arWallet" class="mt-1 block text-sm text-emerald-900/80">When your plan ends, the price of your plan is taken from your <b>account balance</b> automatically, so you never lose your number. Keep enough balance.</span>
          <span id="arCard" class="mt-1 hidden text-sm text-emerald-900/80">Before your plan ends we notify you, and you renew by card in one step.</span>
          <span class="mt-1 block text-sm font-semibold text-emerald-900">You can cancel auto-renew any time from your order page.</span></span></label>
      </div>
      @if($errors->any())<p class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</p>@endif
      <div class="mt-6 flex justify-between"><button type="button" data-back class="btn-outline px-6 py-3">← Back</button><button id="payBtn" class="btn-primary px-8 py-3">Pay now</button></div>
    </section>

    {{-- Compare --}}
    <section class="card mt-8 overflow-x-auto p-5 sm:p-6" data-page="1">
      <h2 class="text-lg font-bold">Compare packages</h2>
      <table class="mt-3 min-w-full text-sm"><thead><tr class="border-b border-slate-100 text-left text-xs uppercase tracking-wider text-slate-400"><th class="py-2 pr-4">What you get</th><th class="py-2 pr-4">300 Minutes</th><th class="py-2">Unlimited Minutes</th></tr></thead>
      <tbody class="divide-y divide-slate-100">
        <tr><td class="py-2 pr-4 font-medium">Text, send and receive</td><td class="pr-4">Unlimited</td><td>Unlimited</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Calling minutes</td><td class="pr-4">300</td><td>Unlimited</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Free calls to 60+ countries</td><td class="pr-4">Yes, from your 300 minutes</td><td>Yes, up to 1,000 min a month</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Wi-Fi calling and text</td><td class="pr-4">Yes</td><td>Yes</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Use abroad</td><td class="pr-4">Yes*</td><td>Yes*</td></tr>
        <tr><td class="py-2 pr-4 font-medium">Months</td><td class="pr-4">1, 6 or 12</td><td>1, 6 or 12</td></tr>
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
      <p id="sumWhere" class="text-sm text-slate-500"></p>
      <div class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-sm">
        <div class="flex justify-between"><span class="text-slate-500">Plan</span><b id="sumBase"></b></div>
        <div id="rowFee" class="flex justify-between"><span class="text-slate-500">One-time number fee</span><b id="sumFee"></b></div>
        <div class="flex justify-between"><span id="taxLbl" class="text-slate-500">Estimated tax</span><b id="sumTax" class="text-slate-400">Choose a state</b></div>
      </div>
      <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-4"><span class="text-sm text-slate-500">Total</span><b id="sumTotal" class="text-3xl tracking-tight"></b></div>
      <p class="mt-1 text-[11px] leading-snug text-slate-400">Tax is an estimate for your state. The exact amount depends on your location.</p>
      <div class="mt-5 border-t border-slate-100 pt-4"><p class="text-sm font-bold">What you get</p><ul id="sumFeatures" class="mt-2 space-y-1.5 text-sm text-slate-700"></ul></div>
      <div class="mt-4 border-t border-slate-100 pt-4"><p class="text-sm font-bold">What happens next</p>
        <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-slate-600"><li>You pay. Your order shows <b>Processing</b>.</li><li>We prepare your number and approve the order.</li><li>Your eSIM details (QR code and activation code) appear on your order page.</li></ol></div>
    </div>
  </div>
  </div>
</form>

<script>
(function () {
  var products = @json($products);
  var taxes = @json($taxes);
  var fee = {{ (float) $fee }};
  var form = document.getElementById('esimForm');
  var page = 1;
  function q(s) { return form.querySelector(s); }
  function currentProduct() {
    var r = q('input[name=product_id]:checked');
    return r ? products.filter(function (p) { return String(p.id) === r.value; })[0] : null;
  }
  function refresh() {
    var p = currentProduct();
    if (!p) { var first = q('input[name=product_id]'); if (first) { first.checked = true; p = currentProduct(); } }
    if (!p) return;
    form.querySelectorAll('fieldset[data-plans-for]').forEach(function (fs) {
      var on = fs.getAttribute('data-plans-for') === String(p.id);
      fs.hidden = !on; fs.disabled = !on; fs.classList.toggle('hidden', !on);
    });
    var fs = q('fieldset[data-plans-for="' + p.id + '"]');
    var plan = fs.querySelector('input[name=plan_id]:checked');
    if (!plan) { plan = fs.querySelector('input[name=plan_id]'); if (plan) plan.checked = true; }
    document.getElementById('sumTitle').textContent = 'US eSIM Number - ' + p.title;
    document.getElementById('sumPlan').textContent = plan ? plan.getAttribute('data-label') : '';
    var base = plan ? parseFloat(plan.getAttribute('data-price')) : 0;
    var st = q('[name=state]').value, zp = q('[name=zip]').value.trim();
    var rate = taxes[st] || 0;
    var tax = Math.round((base + fee) * rate) / 100;
    var price = base + fee + tax;
    document.getElementById('sumBase').textContent = plan ? '$' + base.toFixed(2) : '';
    document.getElementById('rowFee').classList.toggle('hidden', fee <= 0);
    document.getElementById('sumFee').textContent = '$' + fee.toFixed(2);
    document.getElementById('taxLbl').textContent = st && rate ? 'Estimated tax (' + st + ' ' + rate + '%)' : 'Estimated tax';
    var tEl = document.getElementById('sumTax');
    tEl.textContent = st ? '$' + tax.toFixed(2) : 'Choose a state';
    tEl.className = st ? '' : 'text-slate-400';
    document.getElementById('sumTotal').textContent = plan ? '$' + price.toFixed(2) : '';
    document.getElementById('payBtn').textContent = plan ? 'Pay now · $' + price.toFixed(2) : 'Pay now';
    document.getElementById('lowBalance').classList.toggle('hidden', price <= {{ (float) $balance }});
    document.getElementById('sumWhere').textContent = (st || zp) ? ((st || '') + (zp ? ' · ZIP ' + zp : '')) : '';
    var ul = document.getElementById('sumFeatures'); ul.innerHTML = '';
    p.features.forEach(function (f) {
      var li = document.createElement('li'); li.className = 'flex gap-2';
      var a = document.createElement('span'); a.className = 'text-emerald-600'; a.textContent = '✓';
      var b = document.createElement('span'); b.textContent = f;
      li.appendChild(a); li.appendChild(b); ul.appendChild(li);
    });
    var m = q('input[name=method]:checked');
    var card = m && m.value === 'card';
    document.getElementById('arWallet').classList.toggle('hidden', card);
    document.getElementById('arCard').classList.toggle('hidden', !card);
  }
  function show(n) {
    page = n;
    form.querySelectorAll('[data-page]').forEach(function (el) {
      var pg = el.getAttribute('data-page');
      el.hidden = pg !== String(n);
    });
    form.querySelectorAll('[data-dot]').forEach(function (li) {
      var d = parseInt(li.getAttribute('data-dot'), 10);
      var dot = li.querySelector('.dot'), lbl = li.querySelector('.lbl');
      dot.className = 'dot grid h-8 w-8 shrink-0 place-items-center rounded-full ' + (d <= n ? 'bg-brand-700 text-white' : 'bg-slate-200 text-slate-500');
      lbl.className = 'lbl ' + (d <= n ? 'text-slate-900' : 'text-slate-400');
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
    refresh();
  }
  function validPage2() {
    var err = document.getElementById('p2err'), msg = '';
    if (!q('input[name=plan_id]:checked')) msg = 'Please choose how many months.';
    else if (!q('[name=state]').value) msg = 'Please choose a state.';
    else if (!/^\d{5}(-\d{4})?$/.test(q('[name=zip]').value.trim())) msg = 'Enter a valid US ZIP code (5 digits, for example 90210).';
    err.textContent = msg; err.classList.toggle('hidden', !msg);
    return !msg;
  }
  form.addEventListener('click', function (e) {
    if (e.target.closest('[data-next]')) { if (page === 2 && !validPage2()) return; show(page + 1); }
    else if (e.target.closest('[data-back]')) show(page - 1);
  });
  form.addEventListener('change', refresh);
  form.addEventListener('input', refresh);
  form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && page < 3 && e.target.tagName !== 'BUTTON') { e.preventDefault(); } });
  form.addEventListener('submit', function (e) {
    if (page < 3) { e.preventDefault(); return; }
    if (!validPage2()) { e.preventDefault(); show(2); }
  });
  show(parseInt(form.getAttribute('data-start'), 10) || 1);
})();
</script>
@endif
@endsection
