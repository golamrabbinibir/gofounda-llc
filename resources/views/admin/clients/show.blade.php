@extends('layouts.admin')
@section('title',$user->name)
@section('content')
<x-page-head :title="$user->name" :back="['Clients', route('admin.clients.index')]" :sub="'Client CL-'.str_pad($user->id,4,'0',STR_PAD_LEFT)">
    <x-slot:actions><a href="{{ route('admin.emails.compose',['to'=>$user->email]) }}" class="ibtn !py-2.5">Send email</a><x-badge :status="$user->status"/></x-slot:actions>
</x-page-head>
<div class="mt-5 card flex flex-wrap items-center gap-5 !p-5">
    <x-avatar :name="$user->name" size="h-16 w-16 text-2xl"/>
    <div class="min-w-0 flex-1 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2 xl:grid-cols-4">
        <div><p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Email</p><p class="truncate font-medium">{{ $user->email }}</p></div>
        <div><p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Phone</p><p class="font-medium">{{ $user->phone ?: '—' }}</p></div>
        <div><p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Country</p><p class="font-medium">{{ $user->country ?: '—' }}</p></div>
        <div><p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Joined · Last login</p><p class="font-medium">{{ $user->created_at->format('M d, Y') }} · {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'never' }}</p></div>
    </div>
</div>
<div class="mt-6 grid xl:grid-cols-3 gap-6">
<div class="space-y-6">
<div class="rounded-3xl p-6 text-white" style="background:linear-gradient(135deg,#6d2689,#9b3dbd 55%,#e63e66)"><p class="text-sm text-white/70">Wallet balance</p><p class="mt-1 text-4xl font-extrabold tracking-tight">{{ money($balance) }}</p><p class="mt-3 text-xs text-white/60">{{ $orders->count() }} recent orders</p></div>
<form method="POST" action="{{ route('admin.clients.topup',$user) }}" class="card p-5 space-y-3">@csrf<h2 class="font-bold">Client self top-up</h2>
<p class="text-sm text-slate-500">Now: <b class="{{ $user->canTopup() ? 'text-emerald-600' : 'text-slate-700' }}">{{ $user->canTopup() ? 'ON' : 'OFF' }}</b> @if($user->topup_enabled === null)(site default)@endif</p>
<select name="topup" class="input"><option value="default" @selected($user->topup_enabled === null)>Follow site default ({{ config('app.self_topup') ? 'ON' : 'OFF' }})</option><option value="on" @selected($user->topup_enabled === true)>ON - client can add funds</option><option value="off" @selected($user->topup_enabled === false)>OFF - only admin adds balance</option></select>
<button class="btn-ghost w-full justify-center">Save</button></form>
<form method="POST" action="{{ route('admin.clients.wallet',$user) }}" class="card p-5 space-y-3" x-data="{ dir: '{{ old('direction','credit') }}' }" onsubmit="return confirm('Apply this balance adjustment?')">@csrf<h2 class="font-bold">Adjust balance</h2>
@if($errors->any())<p class="rounded-lg bg-rose-50 p-2.5 text-sm text-rose-700">{{ $errors->first() }}</p>@endif
<select name="direction" x-model="dir" class="input"><option value="credit">Add balance (credit)</option><option value="debit">Deduct balance (debit)</option></select>
<input name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required placeholder="Amount" class="input">
<div x-show="dir === 'credit'" x-cloak class="space-y-3 rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
<p class="text-xs font-bold uppercase tracking-wider text-slate-500">How did the client pay?</p>
<select name="paid_via" :required="dir === 'credit'" class="input"><option value="">Select payment method</option>@foreach($payOptions as $po)<option value="{{ $po }}" @selected(old('paid_via') === $po)>{{ $po }}</option>@endforeach</select>
<input name="payment_ref" value="{{ old('payment_ref') }}" :required="dir === 'credit'" maxlength="190" placeholder="Transaction ID of the client's payment" class="input">
</div>
<input name="reason" value="{{ old('reason') }}" required placeholder="Reason (required, audited)" class="input"><button class="btn-primary w-full justify-center">Apply adjustment</button></form>

</div>
<div class="xl:col-span-2 space-y-6">
<div class="card !p-0"><div class="border-b border-slate-100 px-5 py-4 font-bold">Orders</div><div class="divide-y">@forelse($orders as $o)<a href="{{ route('admin.orders.show',$o->id) }}" class="flex justify-between px-5 py-3 hover:bg-slate-50"><span class="text-sm font-semibold">{{ $o->order_no }}</span><span class="flex items-center gap-3"><span class="font-bold text-sm">{{ money($o->total) }}</span><x-badge :status="$o->status"/></span></a>@empty<p class="p-6 text-center text-sm text-slate-500">No orders.</p>@endforelse</div></div>
<div class="card !p-0"><div class="border-b border-slate-100 px-5 py-4 font-bold">Wallet transactions</div><div class="divide-y">@forelse($tx as $t)<div class="flex justify-between px-5 py-3"><div><p class="text-sm font-semibold capitalize">{{ str_replace('_',' ',$t->type) }}</p><p class="text-xs text-slate-500 font-mono">{{ $t->txn_id }} · {{ $t->created_at->format('M d, H:i') }}</p>@if($t->note)<p class="text-xs text-slate-500">{{ $t->note }}</p>@endif @if($t->paid_via)<p class="text-xs font-semibold text-slate-600">Paid via {{ $t->paid_via }} · {{ $t->payment_ref }}</p>@endif</div><p class="font-bold text-sm {{ $t->direction==='credit'?'text-emerald-600':'text-rose-600' }}">{{ $t->direction==='credit'?'+':'−' }}{{ money($t->amount) }}</p></div>@empty<p class="p-6 text-center text-sm text-slate-500">None.</p>@endforelse</div></div>
</div></div>
@endsection
