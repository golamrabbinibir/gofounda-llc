@extends('layouts.client')
@section('title','Add Funds — '.config('app.name'))
@section('client')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<div class="flex flex-wrap items-end justify-between gap-3">
  <div>
    <a href="{{ route('wallet') }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Wallet</a>
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Add Funds</h1>
    <p class="mt-1 text-sm text-slate-500">Top up your balance in three quick steps. Crypto payments are the fastest way.</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3"><p class="text-xs text-slate-500">Current balance</p><p class="text-xl font-extrabold">{{ money($balance) }}</p></div>
</div>

@if($methods->isEmpty())
<div class="mt-6 card p-8 text-center text-slate-500">No payment method is enabled yet. Please contact support.</div>
@else
<div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]"
 x-data="{
   step: 1, usd: '', m: null, copied: false, methods: @js($methods),
   get cur(){ return this.methods.find(x => x.id === this.m) },
   get amt(){ return parseFloat(this.usd) || 0 },
   get isCrypto(){ return this.cur && this.cur.driver === 'crypto' },
   get isBdt(){ return this.cur && this.cur.driver === 'bdt' },
   get manual(){ return this.cur && this.cur.manual },
   get formAmount(){ return this.isBdt && this.cur.rate ? (this.amt * this.cur.rate).toFixed(2) : this.amt.toFixed(2) },
   pick(id){ this.m = id; this.step = 3; this.copied = false; this.$nextTick(() => this.qr()) },
   copy(t){ navigator.clipboard.writeText(t); this.copied = true; setTimeout(() => this.copied = false, 1600) },
   qr(){ const el = this.$refs.qr; if(!el) return; el.innerHTML=''; if(this.cur && this.cur.address && this.isCrypto && window.qrcode){ const q = qrcode(0,'M'); q.addData(this.cur.address); q.make(); el.innerHTML = q.createImgTag(5,4); } }
 }">

  <div class="min-w-0 space-y-5">
    {{-- progress --}}
    <ol class="flex items-center gap-2 text-sm font-semibold">
      @foreach([[1,'Amount'],[2,'Method'],[3,'Pay']] as [$n,$l])
      <li class="flex items-center gap-2" :class="step >= {{ $n }} ? 'text-slate-900' : 'text-slate-400'">
        <span class="grid h-7 w-7 place-items-center rounded-full text-xs font-bold" :class="step >= {{ $n }} ? 'bg-brand-700 text-white' : 'bg-slate-200 text-slate-500'">{{ $n }}</span>{{ $l }}
      </li>
      @if(! $loop->last)<span class="h-px flex-1 bg-slate-200"></span>@endif
      @endforeach
    </ol>

    {{-- STEP 1 --}}
    <div class="card p-5 sm:p-6" x-show="step === 1">
      <h2 class="font-bold text-lg">How much do you want to add?</h2>
      <div class="mt-4 flex flex-wrap gap-2">
        @foreach([50,100,250,500,1000] as $v)
        <button type="button" @click="usd = '{{ $v }}'" :class="usd == '{{ $v }}' ? 'border-brand-700 bg-brand-50 text-brand-700' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'" class="rounded-xl border px-5 py-2.5 text-sm font-bold">${{ $v }}</button>
        @endforeach
      </div>
      <div class="mt-4">
        <label class="label">Or enter an amount (USD)</label>
        <div class="relative"><span class="absolute inset-y-0 left-4 grid place-items-center text-slate-400">$</span><input type="number" min="1" max="50000" step="0.01" x-model="usd" placeholder="0.00" class="input pl-8 text-lg font-bold"></div>
      </div>
      <button type="button" @click="if(amt >= 1) step = 2" :disabled="amt < 1" class="btn-primary mt-5 w-full justify-center py-3 disabled:cursor-not-allowed disabled:opacity-40">Continue</button>
    </div>

    {{-- STEP 2 --}}
    <div class="card p-5 sm:p-6" x-show="step === 2" x-cloak>
      <div class="flex items-center justify-between"><h2 class="font-bold text-lg">Choose how to pay</h2><button type="button" @click="step = 1" class="text-sm font-semibold text-brand-700">Change amount ($<span x-text="amt.toFixed(2)"></span>)</button></div>
      <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach($methods as $pm)
        @php($ic = ['crypto' => ['₿', '#f3ba2f'], 'bank' => ['🏦', '#334155'], 'bdt' => ['৳', '#e2136e'], 'stripe' => ['💳', '#635bff'], 'paypal' => ['P', '#003087']][$pm['driver']] ?? ['💳', '#64748b'])
        @php($ic = $pm['code'] === 'usdt' ? ['₮', '#26a17b'] : ($pm['code'] === 'binance' ? ['B', '#f3ba2f'] : $ic))
        <button type="button" @click="pick({{ $pm['id'] }})" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:border-slate-300 hover:shadow-md">
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl text-lg font-black text-white" style="background:{{ $ic[1] }}">{{ $ic[0] }}</span>
          <span class="min-w-0"><span class="block font-bold text-slate-900">{{ $pm['name'] }}</span>
          <span class="block text-xs text-slate-500">{{ ['crypto' => 'Crypto · fastest', 'bank' => 'Bank transfer', 'bdt' => 'Mobile wallet (BDT)', 'stripe' => 'Card · instant', 'paypal' => 'PayPal'][$pm['driver']] ?? 'Online payment' }}</span></span>
        </button>
        @endforeach
      </div>
    </div>

    {{-- STEP 3 --}}
    <form method="POST" action="{{ route('wallet.deposit') }}" enctype="multipart/form-data" class="card p-5 sm:p-6 space-y-5" x-show="step === 3" x-cloak onsubmit="this.querySelector('button[type=submit]').disabled=true">
      @csrf
      <input type="hidden" name="payment_method_id" :value="m"><input type="hidden" name="amount" :value="formAmount">
      <div class="flex items-center justify-between"><h2 class="font-bold text-lg" x-text="manual ? 'Send your payment' : 'Continue to payment'"></h2><button type="button" @click="step = 2" class="text-sm font-semibold text-brand-700">Change method</button></div>

      <div class="rounded-2xl bg-slate-50 p-4 text-center">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500" x-text="manual ? 'Send exactly' : 'You will pay'"></p>
        <p class="mt-1 text-3xl font-extrabold text-slate-900"><span x-show="!isBdt">$<span x-text="amt.toFixed(2)"></span></span><span x-show="isBdt" x-cloak>৳<span x-text="formAmount"></span></span></p>
        <p class="mt-1 text-xs text-slate-500" x-show="isBdt" x-cloak>= $<span x-text="amt.toFixed(2)"></span> added to your balance</p>
        <p class="mt-1 text-xs text-slate-500" x-show="isCrypto" x-cloak>via <b x-text="cur && (cur.provider || cur.name)"></b><template x-if="cur && cur.network"><span> · <b x-text="cur.network"></b> network</span></template></p>
      </div>

      <template x-if="manual">
        <div class="space-y-5">
          <div class="grid gap-5 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-center">
            <div x-show="isCrypto" class="mx-auto rounded-2xl border border-slate-200 bg-white p-3" x-ref="qr"></div>
            <div class="min-w-0">
              <template x-if="cur && cur.address">
                <div>
                  <p class="label" x-text="isCrypto ? 'Wallet address' : 'Account / number'"></p>
                  <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-2 pl-3">
                    <code class="min-w-0 flex-1 break-all text-sm font-semibold text-slate-900" x-text="cur.address"></code>
                    <button type="button" @click="copy(cur.address)" class="shrink-0 rounded-lg bg-brand-50 px-3 py-2 text-xs font-bold text-brand-700 hover:bg-brand-100" x-text="copied ? 'Copied ✓' : 'Copy'"></button>
                  </div>
                </div>
              </template>
              <template x-if="cur && !cur.address">
                <pre class="whitespace-pre-wrap break-words rounded-xl border border-slate-200 bg-white p-3 font-sans text-sm text-slate-800" x-text="cur.instructions"></pre>
              </template>
              <p x-show="isCrypto" x-cloak class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Send only on the <b x-text="(cur && cur.network) || 'network shown'"></b> network. Funds sent on another network cannot be recovered.</p>
            </div>
          </div>

          <div>
            <label class="label" x-text="isCrypto ? 'Transaction hash (TXID) or order ID' : (isBdt ? 'Transaction ID (TrxID)' : 'Transfer reference')"></label>
            <input name="user_reference" :required="isCrypto || isBdt" class="input" placeholder="Paste it here after you send the payment">
          </div>
          <div>
            <label class="label">Screenshot of the payment <span class="font-normal text-slate-400">(optional, helps us confirm faster)</span></label>
            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="input !py-1.5">
          </div>
        </div>
      </template>

      @if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
      <button type="submit" class="btn-primary w-full justify-center py-3" x-text="manual ? 'I have sent the payment' : 'Continue to payment'"></button>
    </form>
  </div>

  {{-- side help --}}
  <aside class="space-y-5">
    <div class="card p-5">
      <h3 class="font-bold">How it works</h3>
      <ol class="mt-3 space-y-3 text-sm text-slate-600">
        <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">1</span>Pick an amount and a payment method.</li>
        <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">2</span>Send the payment to the address shown.</li>
        <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">3</span>Paste your transaction ID. We confirm it and your balance updates.</li>
      </ol>
    </div>
    <div class="card p-5">
      <h3 class="font-bold">Recent requests</h3>
      <div class="mt-3 divide-y divide-slate-100">
        @forelse($deposits as $d)
        <div class="flex items-center justify-between gap-3 py-2.5">
          <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $d->method->name }}</p><p class="text-xs text-slate-500">{{ $d->created_at->format('M d, H:i') }}</p></div>
          <div class="text-right"><p class="text-sm font-bold">{{ money($d->amount) }}</p>
          @php($st = $d->status)
          <span class="inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $st === 'approved' ? 'bg-emerald-50 text-emerald-700' : (in_array($st, ['rejected', 'failed']) ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ $st === 'approved' ? 'Completed' : (in_array($st, ['rejected', 'failed']) ? ucfirst($st) : 'Checking') }}</span></div>
        </div>
        @empty
        <p class="py-2 text-sm text-slate-500">No requests yet.</p>
        @endforelse
      </div>
    </div>
  </aside>
</div>
@endif
@endsection
