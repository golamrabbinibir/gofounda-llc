@extends('layouts.admin')
@section('title','Payment Methods')
@section('content')
@php
$tabs = ['all' => ['All', $total], 'bank' => ['Bank Transfer', $counts['bank'] ?? 0], 'bdt' => ['Mobile Wallet', $counts['bdt'] ?? 0], 'crypto' => ['Crypto', $counts['crypto'] ?? 0], 'stripe' => ['Stripe', $counts['stripe'] ?? 0], 'paypal' => ['PayPal', $counts['paypal'] ?? 0]];
$pill = ['bank' => 'bg-slate-100 text-slate-700', 'bdt' => 'bg-pink-50 text-pink-700', 'crypto' => 'bg-amber-50 text-amber-700', 'stripe' => 'bg-indigo-50 text-indigo-700', 'paypal' => 'bg-sky-50 text-sky-700'];
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900">Payment Account List</h1>
    <p class="mt-1 text-sm text-slate-500">Accounts clients can use to add balance to their wallet.</p></div>
    <a href="{{ route('admin.methods.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">+ Add Payment Account</a>
</div>

<div class="mt-6 flex flex-wrap gap-2">
@foreach($tabs as $k => [$l,$n])
@continue($k !== 'all' && $n === 0)
<a href="{{ route('admin.methods', $k !== 'all' ? ['type' => $k] : []) }}" class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition {{ ($type ?? 'all') === $k ? 'border-slate-900 bg-white text-slate-900 shadow-sm' : 'border-transparent bg-white/70 text-slate-600 hover:bg-white' }}">{{ $l }}<span class="text-xs font-medium text-slate-400">{{ $n }}</span></a>
@endforeach
</div>

@if($errors->any())<div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif

<div class="mt-5 card overflow-hidden">
<div class="overflow-x-auto">
<table class="min-w-full">
<thead><tr class="border-b border-slate-100 bg-slate-50/70"><th class="th">Type</th><th class="th">Account</th><th class="th">Number / ID</th><th class="th">Fee</th><th class="th">Used</th><th class="th">Status</th><th class="th text-right">Actions</th></tr></thead>
<tbody class="divide-y divide-slate-100">
@forelse($methods as $m)
@php
$num = match($m->driver) { 'bank' => $m->cfg('account_number'), 'crypto' => $m->cfg('address'), 'bdt' => $m->cfg('number'), default => null };
$sub = match($m->driver) { 'bank' => trim(($m->cfg('holder') ?? '').' · '.($m->cfg('branch') ?? ''), ' ·'), 'crypto' => $m->cfg('network'), 'bdt' => trim(($m->cfg('wallet_type') ?? '').($m->rate ? ' · $1 = ৳'.rtrim(rtrim(number_format($m->rate,2),'0'),'.') : ''), ' ·'), 'stripe' => 'Cards (Stripe Checkout)', 'paypal' => 'PayPal checkout', default => '' };
@endphp
<tr class="hover:bg-slate-50/60">
<td class="td"><span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $pill[$m->driver] ?? 'bg-slate-100 text-slate-700' }}">{{ $m->typeLabel() }}</span></td>
<td class="td"><p class="font-semibold text-slate-900">{{ $m->name }}</p>@if($sub)<p class="text-xs text-slate-500">{{ $sub }}</p>@endif</td>
<td class="td font-mono text-[13px] text-slate-700 max-w-[16rem] truncate">{{ $num ?: ($m->isManual() ? '—' : '') }}</td>
<td class="td">{{ rtrim(rtrim(number_format($m->fee_percent,2),'0'),'.') }}%</td>
<td class="td text-slate-500">{{ $m->deposits_count }}</td>
<td class="td"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $m->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}"><span class="h-1.5 w-1.5 rounded-full {{ $m->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $m->is_active ? 'Active' : 'Disabled' }}</span></td>
<td class="td"><div class="flex items-center justify-end gap-2">
<a href="{{ route('admin.methods.edit',$m) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
<form method="POST" action="{{ route('admin.methods.toggle',$m) }}">@csrf<button class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ $m->is_active ? 'Disable' : 'Enable' }}</button></form>
@if($m->isManual())<form method="POST" action="{{ route('admin.methods.destroy',$m) }}" onsubmit="return confirm('Delete this payment account?')">@csrf @method('DELETE')<button class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Delete</button></form>@endif
</div></td></tr>
@empty
<tr><td colspan="7" class="p-10 text-center text-sm text-slate-500">No payment accounts here yet.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
