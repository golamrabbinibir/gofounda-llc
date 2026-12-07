@extends('layouts.app')
@section('title', 'Payment — '.config('app.name'))
@section('content')
@if(($intent['extra'] ?? []) && $product->type === 'llc_package')
@include('llc._start-shell', ['step' => 3])
@else
<div class="max-w-5xl mx-auto px-4 sm:px-6 pt-8"><a href="{{ $intent['back'] ?? route('home') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← Back</a></div>
@endif
@php($firstCrypto = $crypto->first())
<div class="max-w-5xl mx-auto px-4 sm:px-6 mt-6 pb-16 grid gap-6 lg:grid-cols-3"
     x-data="{ m: '{{ $enough ? 'wallet' : ($crypto->isNotEmpty() ? 'crypto' : ($card ? 'card' : 'wallet')) }}', pm: {{ $firstCrypto?->id ?? 'null' }} }">
    <form method="POST" action="{{ route('pay.submit') }}" enctype="multipart/form-data" class="lg:col-span-2 space-y-4">
        @csrf
        <input type="hidden" name="method" :value="m">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Choose how to pay</h1>
            <p class="mt-1 text-sm text-slate-500">Total to pay: <b class="text-slate-900">{{ money($q['total'] / 100) }}</b> @if(!empty($intent['state']))({{ $intent['state'] }} LLC, state fee included)@endif</p>
        </div>
        @if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif

        {{-- Wallet --}}
        <div class="card overflow-hidden" :class="m === 'wallet' ? 'ring-2 ring-brand-500' : ''">
            <button type="button" @click="m='wallet'" class="flex w-full items-center justify-between gap-3 p-5 text-left">
                <span><span class="block font-extrabold text-slate-900">Account balance</span><span class="block text-sm text-slate-500">Your balance: {{ money($balance) }}</span></span>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $enough ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $enough ? 'Instant' : 'Not enough' }}</span>
            </button>
            <div x-show="m==='wallet'" x-cloak class="border-t border-slate-100 bg-slate-50/60 p-5 text-sm">
                @if($enough)
                    <p class="text-slate-600">We take {{ money($q['total'] / 100) }} from your balance and confirm your order right away.</p>
                    <button class="btn-primary mt-4">Pay {{ money($q['total'] / 100) }} from balance</button>
                @else
                    <p class="text-slate-600">You need {{ money(($q['total'] / 100) - $balance) }} more. <a href="{{ route('wallet.add') }}" class="font-semibold text-brand-700 underline">Add funds</a>, or pay by crypto or card.</p>
                @endif
            </div>
        </div>

        {{-- Crypto --}}
        @if($crypto->isNotEmpty())
        <div class="card overflow-hidden" :class="m === 'crypto' ? 'ring-2 ring-brand-500' : ''">
            <button type="button" @click="m='crypto'" class="flex w-full items-center justify-between gap-3 p-5 text-left">
                <span><span class="block font-extrabold text-slate-900">Crypto (USDT, Binance and more)</span><span class="block text-sm text-slate-500">Send crypto, then our team confirms it</span></span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Pending approval</span>
            </button>
            <div x-show="m==='crypto'" x-cloak class="space-y-4 border-t border-slate-100 bg-slate-50/60 p-5 text-sm">
                <div class="grid gap-2">
                    @foreach($crypto as $c)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border bg-white p-3" :class="pm === {{ $c->id }} ? 'border-brand-500' : 'border-slate-200'">
                        <input type="radio" name="payment_method_id" value="{{ $c->id }}" x-model.number="pm" class="mt-1">
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold text-slate-900">{{ $c->name }}@if($c->cfg('network')) <span class="font-medium text-slate-500">· {{ $c->cfg('network') }}</span>@endif</span>
                            <span class="mt-1 flex items-center gap-2"><code class="min-w-0 flex-1 break-all rounded bg-slate-100 px-2 py-1 text-xs">{{ $c->cfg('address') }}</code><button type="button" class="text-xs font-bold text-brand-700" @click="navigator.clipboard.writeText(@js($c->cfg('address'))); $el.textContent='Copied'">Copy</button></span>
                        </span>
                    </label>
                    @endforeach
                </div>
                <p class="text-slate-600">Send exactly <b>{{ money($q['total'] / 100) }}</b> (in USDT or the same value) to the address above, then paste the transaction ID (TXID) here.</p>
                <div><label class="label">Transaction ID (TXID)</label><input name="txid" class="input" maxlength="190" :required="m==='crypto'"></div>
                <div><label class="label">Payment screenshot (optional)</label><input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="input"></div>
                <button class="btn-primary">I have paid, submit</button>
                <p class="text-xs text-slate-500">Your order stays pending until we confirm the payment. We email you when it is approved.</p>
            </div>
        </div>
        @endif

        {{-- Card --}}
        @if($card)
        <div class="card overflow-hidden" :class="m === 'card' ? 'ring-2 ring-brand-500' : ''">
            <button type="button" @click="m='card'" class="flex w-full items-center justify-between gap-3 p-5 text-left">
                <span><span class="block font-extrabold text-slate-900">Credit / debit card</span><span class="block text-sm text-slate-500">Secure checkout by Stripe</span></span>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Instant</span>
            </button>
            <div x-show="m==='card'" x-cloak class="border-t border-slate-100 bg-slate-50/60 p-5 text-sm">
                <p class="text-slate-600">You will go to Stripe to enter your card. Your order is confirmed as soon as it is paid.</p>
                <button class="btn-primary mt-4">Pay {{ money($q['total'] / 100) }} by card</button>
            </div>
        </div>
        @endif
    </form>
    @include('llc._start-summary')
</div>
@endsection
