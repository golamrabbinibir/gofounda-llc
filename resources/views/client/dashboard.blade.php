@extends('layouts.client')
@section('title','Dashboard — '.config('app.name'))
@section('client')
@php
$first = explode(' ', auth()->user()->name)[0];
$pct = $total > 0 ? (int) round($completed / $total * 100) : 0;
$unpaidInv = \Illuminate\Support\Facades\Schema::hasTable('invoices') ? \App\Models\Invoice::where('user_id', auth()->id())->where('status', 'unpaid')->get() : collect();
$mbOrders = \App\Models\Order::mailboxOrdersFor(auth()->id());
$mbUnread = $mbOrders->isEmpty() || ! \Illuminate\Support\Facades\Schema::hasTable('mailbox_items') ? 0 : \App\Models\MailboxItem::whereIn('order_id', $mbOrders->pluck('id'))->whereNull('read_at')->count();
@endphp
<div class="flex flex-wrap items-start justify-between gap-4">
    <div><h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ $first }}</h1>
    <p class="mt-1 text-sm text-slate-500">Here's what needs your attention today.</p></div>
    @if($mbOrders->isNotEmpty())
    <a href="{{ route('mailbox.index') }}" class="relative inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white shadow-md hover:opacity-95" style="background:#b8203f"><x-icon name="mail" class="h-4 w-4"/>Premium Mailbox @if($mbUnread)<span class="ml-1 rounded-full bg-white px-2 py-0.5 text-[11px] font-extrabold text-rose-600">{{ $mbUnread }} new</span>@endif</a>
    @endif
</div>

@if($unpaidInv->isNotEmpty())
<a href="{{ $unpaidInv->count() === 1 ? route('invoices.show', $unpaidInv->first()) : route('invoices.index') }}" class="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3.5 hover:bg-amber-100 transition">
    <span class="text-sm font-semibold text-amber-900">🧾 You have {{ $unpaidInv->count() }} unpaid invoice{{ $unpaidInv->count() > 1 ? 's' : '' }} ({{ money($unpaidInv->sum('total')) }})</span>
    <span class="text-sm font-bold text-amber-800">View &amp; pay →</span>
</a>
@endif

@unless(\App\Support\Site::isLlc())
<div class="mt-4 relative overflow-hidden rounded-2xl px-5 py-4 text-white shadow-lg shadow-brand-900/10" style="background:linear-gradient(120deg,#6d2689 0%,#9b3dbd 55%,#e63e66 100%)">
    <div class="relative flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <div class="flex items-center gap-4 min-w-0">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/15"><x-icon name="wallet" class="h-6 w-6"/></span>
            <div class="min-w-0"><p class="text-xs text-white/70">Wallet balance</p><p class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">{{ money($balance) }}</p></div>
        </div>
        <div class="hidden md:block w-56"><div class="flex justify-between text-[11px] text-white/80"><span>Orders completed</span><span>{{ $completed }}/{{ $total }}</span></div>
        <div class="mt-1 h-1.5 rounded-full bg-white/20 overflow-hidden"><div class="h-full rounded-full bg-emerald-400" style="width:{{ $pct }}%"></div></div></div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('wallet') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3.5 py-2 text-sm font-bold text-brand-800 hover:bg-slate-100"><x-icon name="plus" class="h-4 w-4"/>Add balance</a>
        </div>
    </div>
</div>
@endunless

<div class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
@foreach([['Total orders',$total,'orders','All time','text-brand-600 bg-brand-50'],['Pending',$pending,'clock',$pending ? 'In progress' : 'All clear','text-amber-600 bg-amber-50'],['Completed',$completed,'check','Done','text-emerald-600 bg-emerald-50'],['Active services',$active,'bolt',$active ? 'Running' : 'None yet','text-violet-600 bg-violet-50']] as [$l,$v,$ic,$cap,$tone])
<div class="card p-4 "><div class="flex items-start justify-between"><span class="grid h-10 w-10 place-items-center rounded-full {{ $tone }}"><x-icon :name="$ic" class="h-5 w-5"/></span><span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ $cap }}</span></div>
<p class="mt-3 text-2xl sm:text-3xl font-extrabold">{{ $v }}</p><p class="text-xs text-slate-500">{{ $l }}</p></div>@endforeach
</div>
<div class="mt-6 grid grid-cols-[minmax(0,1fr)] xl:grid-cols-2 gap-6">
<div class="card"><div class="flex justify-between px-5 py-4 border-b border-slate-100"><h2 class="font-bold">Recent orders</h2><a href="{{ route('orders.index') }}" class="text-sm text-brand-600 font-semibold">All</a></div>
<div class="divide-y divide-slate-100">@forelse($recent as $o)
<a href="{{ route('orders.show',$o) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><div class="min-w-0"><p class="text-sm font-semibold truncate">{{ $o->items->first()->title_snapshot ?? $o->order_no }}</p><p class="text-xs text-slate-500">{{ $o->order_no }} · {{ $o->created_at->format('M d') }}</p></div><div class="text-right"><p class="text-sm font-bold">{{ money($o->total) }}</p><x-badge :status="$o->status"/></div></a>
@empty<p class="px-5 py-8 text-center text-sm text-slate-500">No orders yet. <a class="text-brand-600 font-semibold" href="{{ route('products.index') }}">Browse the marketplace</a></p>@endforelse</div></div>
<div class="card"><div class="flex justify-between px-5 py-4 border-b border-slate-100"><h2 class="font-bold">Recent transactions</h2><a href="{{ route('wallet') }}" class="text-sm text-brand-600 font-semibold">All</a></div>
<div class="divide-y divide-slate-100">@forelse($transactions as $t)
<div class="flex items-center justify-between gap-3 px-5 py-3"><div><p class="text-sm font-semibold capitalize">{{ str_replace('_',' ',$t->type) }}</p><p class="text-xs text-slate-500">{{ $t->txn_id }}</p></div><p class="text-sm font-bold {{ $t->direction==='credit' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->direction==='credit' ? '+' : '−' }}{{ money($t->amount) }}</p></div>
@empty<p class="px-5 py-8 text-center text-sm text-slate-500">No transactions yet.</p>@endforelse</div></div>
</div>
@endsection
