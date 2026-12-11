@extends('layouts.client')
@section('title','My Wallet — '.config('app.name'))
@section('client')
<h1 class="text-2xl font-extrabold tracking-tight">My Wallet</h1>
<div class="mt-5 grid lg:grid-cols-5 gap-6">
<div class="lg:col-span-2 space-y-6">
<div class="rounded-3xl bg-gradient-to-br from-slate-900 to-slate-700 p-6 text-white"><p class="text-sm text-white/60">Available balance</p><p class="mt-1 text-4xl font-extrabold">{{ money($balance) }}</p></div>
@php
$brand = ['bank'=>['🏦','#334155'],'binance'=>['B','#F3BA2F'],'usdt'=>['₮','#26A17B'],'bdt'=>['b','#E2136E'],'nagad'=>['N','#F6921E'],'stripe'=>['💳','#635BFF'],'paypal'=>['P','#003087']];
$sub = fn($pm) => in_array($pm->driver,['bdt']) ? 'BDT · $1 = ৳'.rtrim(rtrim(number_format((float)$pm->rate,2),'0'),'.') : ($pm->driver==='crypto' ? 'Crypto · USD' : ($pm->driver==='bank' ? 'Bank transfer · USD' : 'Card · instant'));
@endphp
@php($fb = ['bank'=>['🏦','#334155'],'crypto'=>['₿','#f3ba2f'],'bdt'=>['৳','#e2136e']])
@if(\App\Support\Site::isLlc())
<div class="card p-5">
@if(auth()->user()->canTopup())
<h2 class="font-bold">Add funds</h2>
<p class="mt-1 text-sm text-slate-500">Top up with crypto in a few clicks. Pick an amount, send the payment and paste your transaction ID.</p>
<a href="{{ route('wallet.add') }}" class="btn-primary mt-4 w-full justify-center py-3">+ Add funds</a>
@else
<h2 class="font-bold">Your balance</h2>
<p class="mt-1 text-sm text-slate-500">Your balance is added by our team. You can also pay for any order by card or crypto at checkout. Need balance added? Contact support.</p>
<a href="{{ route('tickets.create') }}" class="btn-ghost mt-4 w-full justify-center py-3">Contact support</a>
@endif
</div>
@else
<div class="card p-5" x-data="{ m: {{ $methods->first()->id ?? 'null' }}, amt: '', copied: false, rates: @js($methods->pluck('rate','id')->map(fn($r)=>(float)$r)), manual: ['bank','crypto','bdt'], drivers: @js($methods->pluck('driver','id')), ins: @js($methods->pluck('instructions','id')), colors: @js($methods->mapWithKeys(fn($p)=>[$p->id=>($brand[$p->code][1] ?? ($fb[$p->driver][1] ?? '#64748b'))])) }">
<h2 class="font-bold">Add balance</h2>
@if($methods->isEmpty())<p class="mt-3 text-sm text-slate-500">No payment method is enabled yet. Please contact support.</p>
@else
<form method="POST" action="{{ route('wallet.deposit') }}" enctype="multipart/form-data" class="mt-4 space-y-5" onsubmit="this.querySelector('button[type=submit]').disabled=true">@csrf
<input type="hidden" name="payment_method_id" :value="m">
<div><p class="label">Choose a payment method</p>
<div class="grid grid-cols-2 gap-2.5">
@foreach($methods as $pm)
@php($b = $brand[$pm->code] ?? ($fb[$pm->driver] ?? ['💳','#64748b']))
<button type="button" @click="m = {{ $pm->id }}; copied = false" :class="m === {{ $pm->id }} ? 'border-transparent ring-2 ring-brand-500 bg-brand-50/50 shadow-md' : 'border-slate-200 hover:border-slate-300 hover:shadow-sm'" class="relative flex flex-col items-start gap-1.5 rounded-2xl border bg-white p-3 text-left transition">
<span class="grid h-10 w-10 place-items-center rounded-xl text-base font-black text-white shadow-sm" style="background:{{ $b[1] }}">{{ $b[0] }}</span>
<span class="text-sm font-bold leading-tight text-slate-900">{{ $pm->name }}</span>
<span class="text-[11px] leading-tight text-slate-500">{{ $sub($pm) }}</span>
<span x-show="m === {{ $pm->id }}" x-cloak class="absolute right-2 top-2 grid h-5 w-5 place-items-center rounded-full bg-brand-600 text-[11px] font-bold text-white">✓</span>
</button>
@endforeach
</div></div>

<div><label class="label" x-text="drivers[m]==='bdt' ? 'Amount you are sending (BDT ৳)' : 'Amount (USD $)'"></label><input name="amount" x-model="amt" type="number" step="0.01" min="1" required class="input" :placeholder="drivers[m]==='bdt' ? '5000' : '500.00'">
<p x-show="drivers[m]==='bdt'" x-cloak class="mt-2 rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-sm text-emerald-800">Rate: <b>$1 = ৳<span x-text="rates[m]||'—'"></span></b> · You will get <b>$<span x-text="(rates[m] && amt) ? (amt/rates[m]).toFixed(2) : '0.00'"></span></b> in your wallet.</p></div>

<template x-if="manual.includes(drivers[m])"><div class="space-y-4">
<div class="overflow-hidden rounded-2xl border" :style="'border-color:'+colors[m]+'55'">
<div class="flex items-center justify-between px-4 py-2 text-xs font-bold uppercase tracking-wide text-white" :style="'background:'+colors[m]"><span>Send your payment here</span>
<button type="button" @click="navigator.clipboard.writeText(ins[m]); copied = true; setTimeout(()=>copied=false,1500)" class="rounded-lg bg-white/20 px-2.5 py-1 normal-case hover:bg-white/30"><span x-text="copied ? 'Copied ✓' : 'Copy'"></span></button></div>
<pre class="whitespace-pre-wrap break-words bg-white px-4 py-3 font-sans text-sm leading-relaxed text-slate-800" x-text="ins[m]"></pre></div>
<div><label class="label" x-text="drivers[m]==='crypto' ? 'Transaction hash (TXID) or Binance order ID' : (drivers[m]==='bdt' ? 'Transaction ID (TrxID)' : 'Transfer reference / transaction ID')"></label><input name="user_reference" class="input"></div>
<div><label class="label">Payment proof (screenshot, jpg, png, pdf)</label><input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="input"></div></div></template>
<button type="submit" class="btn-primary w-full justify-center py-3"><span x-text="manual.includes(drivers[m]) ? 'Submit deposit request' : 'Continue to payment'"></span></button>
</form>@endif</div>
@endif</div>

<div class="lg:col-span-3 space-y-6">
<div class="card"><div class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 border-b border-slate-100"><h2 class="font-bold">Transaction history</h2>
<div class="flex gap-1 text-xs font-semibold">@foreach([[null,'All'],['deposit','Deposits'],['purchase','Purchases'],['refund','Refunds']] as [$k,$l])<a href="{{ route('wallet', $k ? ['type'=>$k] : []) }}" class="rounded-lg px-3 py-1.5 {{ $tab===$k ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $l }}</a>@endforeach</div></div>
<div class="md:hidden divide-y divide-slate-100">@forelse($tx as $t)<div class="flex items-center justify-between gap-3 px-4 py-3"><div class="min-w-0"><p class="text-sm font-semibold capitalize">{{ str_replace('_',' ',$t->type) }}</p><p class="text-[11px] text-slate-500 truncate">{{ $t->created_at->format('M d, Y H:i') }} · {{ $t->txn_id }}</p>@if($t->paid_via)<p class="text-[11px] text-slate-500 truncate">Paid via {{ $t->paid_via }} · {{ $t->payment_ref }}</p>@endif</div><div class="text-right"><p class="font-bold {{ $t->direction==='credit' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->direction==='credit' ? '+' : '−' }}{{ money($t->amount) }}</p><p class="text-[11px] text-slate-400">Bal {{ money($t->balance_after) }}</p></div></div>@empty<p class="px-4 py-8 text-center text-sm text-slate-500">No transactions.</p>@endforelse</div>
<div class="overflow-x-auto hidden md:block"><table class="min-w-full divide-y divide-slate-100"><thead><tr><th class="th">Transaction</th><th class="th">Type</th><th class="th text-right">Amount</th><th class="th text-right">Balance</th></tr></thead><tbody class="divide-y divide-slate-100">
@forelse($tx as $t)<tr><td class="td"><p class="font-mono text-xs">{{ $t->txn_id }}</p><p class="text-xs text-slate-500">{{ $t->created_at->format('M d, Y H:i') }}</p></td><td class="td capitalize">{{ str_replace('_',' ',$t->type) }}@if($t->paid_via)<p class="text-xs normal-case text-slate-500">Paid via {{ $t->paid_via }}<br><span class="font-mono">{{ $t->payment_ref }}</span></p>@endif</td><td class="td text-right font-bold {{ $t->direction==='credit' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->direction==='credit' ? '+' : '−' }}{{ money($t->amount) }}</td><td class="td text-right text-slate-500">{{ money($t->balance_after) }}</td></tr>
@empty<tr><td colspan="4" class="td text-center text-slate-500 py-10">No transactions.</td></tr>@endforelse</tbody></table></div>
<div class="px-5 py-3">{{ $tx->links() }}</div></div>

<div class="card"><div class="px-5 py-4 border-b border-slate-100"><h2 class="font-bold">Deposit requests</h2></div>
<div class="divide-y divide-slate-100">@forelse($deposits as $d)<div class="flex items-center justify-between gap-3 px-5 py-3"><div><p class="text-sm font-semibold">{{ $d->deposit_no }} · {{ $d->method->name }}</p><p class="text-xs text-slate-500">{{ $d->created_at->format('M d, H:i') }}@if($d->admin_note) · {{ $d->admin_note }}@endif</p></div><div class="text-right"><p class="font-bold text-sm">{{ money($d->amount) }}</p><x-badge :status="$d->status"/></div></div>@empty<p class="px-5 py-8 text-center text-sm text-slate-500">No deposits yet.</p>@endforelse</div></div>
</div></div>
@endsection
