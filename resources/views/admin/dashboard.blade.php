@extends('layouts.admin')
@section('title','Dashboard')
@section('content')
@php
$top = [
  ['Total revenue', money($revenue), 'Completed sales'],
  ['Wallet balances held', money($walletTotal), 'Across all clients'],
  ['Total clients', $clients, 'Registered accounts'],
  ['Total orders', $orders, $completed.' completed · '.$pending.' pending'],
];
$alertsRow = [
  [$pending.' pending orders', 'waiting for action', route('admin.orders.index'), 'bg-amber-50 border-amber-200 text-amber-900'],
  [$pendingDeposits.' deposit requests', 'waiting for review', route('admin.deposits'), 'bg-slate-50 border-slate-200 text-slate-800'],
  [$openTickets.' open tickets', 'need a reply', route('admin.tickets.index'), 'bg-emerald-50 border-emerald-200 text-emerald-900'],
];
@endphp
<x-page-head title="Admin dashboard" :sub="'Welcome back, '.explode(' ', auth()->user()->name)[0].'. '.now()->format('l, F j').' — here is how the business is doing.'">
    <x-slot:actions>
        <a href="{{ route('admin.orders.index') }}" class="ibtn !py-2.5">Orders</a>
        <a href="{{ route('admin.products.create') }}" class="btn-primary !rounded-lg">+ Add product</a>
    </x-slot:actions>
</x-page-head>

<div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Total revenue" :value="money($revenue)" caption="Completed sales" icon="dollar" tone="orange"/>
    <x-stat label="Wallet balances held" :value="money($walletTotal)" caption="Across all clients" icon="wallet" tone="orange"/>
    <x-stat label="Total clients" :value="$clients" caption="Registered accounts" icon="users" tone="orange"/>
    <x-stat label="Total orders" :value="$orders" :caption="$completed.' completed · '.$pending.' pending'" icon="orders" tone="orange"/>
</div>

<div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
@foreach($alertsRow as [$a,$b,$url,$tone])
<a href="{{ $url }}" class="flex items-center justify-between rounded-2xl border px-5 py-4 text-sm transition hover:shadow-md {{ $tone }}"><span><b>{{ $a }}</b> {{ $b }}</span><span aria-hidden="true">→</span></a>
@endforeach
</div>

<div class="mt-6 card p-5 sm:p-6">
    <div class="flex items-center justify-between"><div><h3 class="font-bold text-slate-900">Sales</h3><p class="text-xs text-slate-500">Last 14 days</p></div><span class="rounded-full bg-[#fdeee3] px-3 py-1 text-xs font-semibold text-[#d9480f]">{{ money(collect($chart)->sum('total')) }}</span></div>
    <div class="relative mt-6">
        <div class="absolute inset-x-0 top-0 h-44 flex flex-col justify-between pointer-events-none">@for($i=0;$i<4;$i++)<div class="border-t border-dashed border-slate-200"></div>@endfor</div>
        <div class="relative flex items-end gap-1.5 sm:gap-2 h-44">@foreach($chart as $c)
            <div class="group flex-1 h-full flex flex-col justify-end items-center gap-1 min-w-0">
                <span class="text-[10px] font-semibold text-orange-700 opacity-0 group-hover:opacity-100 whitespace-nowrap">{{ money($c['total']) }}</span>
                <div class="w-full rounded-t-md min-h-[3px] bg-gradient-to-t from-orange-600 to-orange-300" style="height:{{ max(2, round($c['total']/$chartMax*100)) }}%"></div>
            </div>@endforeach</div>
        <div class="mt-2 flex gap-1.5 sm:gap-2">@foreach($chart as $c)<span class="flex-1 text-center text-[9px] sm:text-[10px] text-slate-400 truncate">{{ $c['day'] }}</span>@endforeach</div>
    </div>
</div>

<div class="mt-6 grid grid-cols-[minmax(0,1fr)] xl:grid-cols-2 gap-6">
<div class="card overflow-hidden"><div class="flex items-center justify-between px-6 py-4 border-b border-slate-100"><h3 class="font-bold">Recent orders</h3><a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-orange-700">View all</a></div>
<div class="divide-y divide-slate-100">@forelse($recentOrders as $o)
<a href="{{ route('admin.orders.show',$o->id) }}" class="flex items-center justify-between gap-3 px-6 py-3 hover:bg-slate-50"><div class="flex items-center gap-3 min-w-0"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{{ strtoupper(substr($o->user->name,0,1)) }}</span><div class="min-w-0"><p class="text-sm font-semibold truncate">{{ $o->order_no }}</p><p class="text-xs text-slate-500 truncate">{{ $o->user->name }}</p></div></div><div class="text-right shrink-0"><p class="text-sm font-bold">{{ money($o->total) }}</p><x-badge :status="$o->status"/></div></a>
@empty<p class="p-8 text-center text-sm text-slate-500">No orders yet.</p>@endforelse</div></div>
<div class="card overflow-hidden"><div class="flex items-center justify-between px-6 py-4 border-b border-slate-100"><h3 class="font-bold">Recent transactions</h3><a href="{{ route('admin.transactions') }}" class="text-sm font-semibold text-orange-700">View all</a></div>
<div class="divide-y divide-slate-100">@forelse($recent as $t)
<div class="flex items-center justify-between gap-3 px-6 py-3"><div class="min-w-0"><p class="text-sm font-semibold capitalize truncate">{{ str_replace('_',' ',$t->type) }} · {{ $t->user->name }}</p><p class="text-xs text-slate-500 font-mono truncate">{{ $t->txn_id }}</p></div><p class="shrink-0 font-bold text-sm {{ $t->direction==='credit' ? 'text-emerald-600':'text-rose-600' }}">{{ $t->direction==='credit'?'+':'−' }}{{ money($t->amount) }}</p></div>
@empty<p class="p-8 text-center text-sm text-slate-500">No transactions yet.</p>@endforelse</div></div>
</div>
@endsection
