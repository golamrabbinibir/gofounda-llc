@extends('layouts.admin')
@section('title','Sales report')
@section('content')
<div><h1 class="text-2xl font-extrabold tracking-tight">Sales report</h1><p class="mt-1 text-sm text-slate-500">Orders, revenue and discounts for the chosen period. Cancelled and refunded orders are not counted as revenue.</p></div>

@component('admin.reports._filters', ['from'=>$from,'to'=>$to,'placeholder'=>'Order no, client'])
    <div><label class="label">Status</label><select name="status" class="input !w-44"><option value="">All</option>@foreach($statuses as $k=>$l)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $l }}</option>@endforeach</select></div>
@endcomponent

<div class="mt-4 grid grid-cols-2 lg:grid-cols-4 card divide-y lg:divide-y-0 lg:divide-x divide-slate-100 !p-0">
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Revenue</p><p class="mt-1 text-2xl font-extrabold">{{ money($stats['revenue']) }}</p><p class="text-xs text-slate-500">Avg order {{ money($stats['avg']) }}</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Orders</p><p class="mt-1 text-2xl font-extrabold">{{ $stats['orders'] }}</p><p class="text-xs text-slate-500">All statuses</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Coupon discounts</p><p class="mt-1 text-2xl font-extrabold">{{ money($stats['discount']) }}</p><p class="text-xs text-slate-500">Given to clients</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Refunded</p><p class="mt-1 text-2xl font-extrabold text-rose-600">{{ money($stats['refunded']) }}</p><p class="text-xs text-slate-500">Returned to wallets</p></div>
</div>

@if($top->count())
<div class="mt-4 card !p-5">
    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Best sellers</p>
    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($top as $t)
            <div class="rounded-xl bg-slate-50 p-3"><p class="line-clamp-1 text-sm font-semibold">{{ $t->title }}</p><p class="text-lg font-extrabold">{{ money($t->revenue) }}</p><p class="text-xs text-slate-400">{{ (int) $t->qty }} sold</p></div>
        @endforeach
    </div>
</div>
@endif

<div class="mt-4 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Order</th><th class="th">Client</th><th class="th">Status</th><th class="th">Discount</th><th class="th text-right">Total</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($rows as $o)
        <tr class="hover:bg-slate-50/70">
            <td class="td"><a href="{{ route('admin.orders.show',$o->id) }}" class="font-mono text-sm font-semibold text-[#d9480f]">{{ $o->order_no }}</a><p class="text-xs text-slate-400">{{ $o->created_at->format('M d, Y H:i') }}</p></td>
            <td class="td"><p class="text-sm font-medium">{{ $o->user?->name }}</p><p class="text-xs text-slate-400">{{ $o->user?->email }}</p></td>
            <td class="td"><x-badge :status="$o->status"/></td>
            <td class="td text-sm">@if($o->discount > 0)<span class="font-semibold text-emerald-600">&minus;{{ money($o->discount) }}</span><p class="text-xs text-slate-400">{{ $o->coupon_code }}</p>@else<span class="text-slate-300">—</span>@endif</td>
            <td class="td text-right font-bold">{{ money($o->total) }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="td py-10 text-center text-slate-400">No orders in this period.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
