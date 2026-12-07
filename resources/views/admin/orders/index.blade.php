@extends('layouts.admin')
@section('title','Orders')
@section('content')
<x-page-head title="Orders" sub="Every order from your clients. Open one to deliver, update its status or message the client.">
    <x-slot:actions>
        <form method="GET" class="flex gap-2">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="searchbox"><x-icon name="doc"/><input name="q" value="{{ request('q') }}" placeholder="Order no, client name or email" class="input !w-64"></div>
            <button class="btn-primary !rounded-lg">Search</button>
        </form>
    </x-slot:actions>
</x-page-head>

@include('admin._pills', ['param' => 'status', 'current' => request('status', ''), 'items' => [
    ['', 'All', $counts->sum()],
    ['pending', 'Pending', $counts['pending'] ?? 0],
    ['awaiting_documents', 'Awaiting documents', $counts['awaiting_documents'] ?? 0],
    ['processing', 'Processing', $counts['processing'] ?? 0],
    ['in_progress', 'In progress', $counts['in_progress'] ?? 0],
    ['completed', 'Completed', $counts['completed'] ?? 0],
    ['cancelled', 'Cancelled', $counts['cancelled'] ?? 0],
]])

<div class="mt-4 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr><th class="th">Order ID</th><th class="th">Customer &amp; product</th><th class="th">Price × Qty</th><th class="th">Sales discount</th><th class="th">Coupon discount</th><th class="th">Total</th><th class="th">Refund</th><th class="th">Status</th><th class="th">Date</th><th class="th">Modified by</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($orders as $o)
        @php
        $it = $o->items->first();
        $qty = $it ? max(1, (int) $it->qty) : 1;
        $unit = $it ? (float) $it->price_snapshot : 0;
        $cmp = $it ? (float) ($it->compare_snapshot ?? $it->product?->compare_price ?? 0) : 0;
        $sale = $cmp > $unit ? ($cmp - $unit) * $qty : 0;
        $refunded = $o->status === 'refunded' || $o->refund;
        $mod = $o->modifiedBy();
        @endphp
        <tr>
            <td class="td"><a class="font-mono text-[13px] font-bold text-[#d9480f]" href="{{ route('admin.orders.show',$o->id) }}">{{ $o->order_no }}</a></td>
            <td class="td"><div class="flex items-start gap-2.5"><x-avatar :name="$o->user->name"/><div class="min-w-0"><p class="truncate text-sm font-semibold text-slate-800">{{ $o->user->name }}</p><p class="truncate text-xs text-slate-500">{{ $o->user->email }}</p><p class="mt-0.5 max-w-[17rem] text-xs font-medium text-sky-700">{{ $it->title_snapshot ?? '—' }}@if($o->items->count() > 1) <span class="text-slate-400">+{{ $o->items->count()-1 }} more</span>@endif</p></div></div></td>
            <td class="td whitespace-nowrap"><span class="font-semibold text-slate-900">{{ money($unit) }}</span><p class="text-xs text-slate-400">Qty {{ $qty }}</p></td>
            <td class="td whitespace-nowrap">@if($sale > 0)<span class="font-semibold text-rose-600">{{ money($sale) }}</span>@else<span class="text-slate-300">{{ money(0) }}</span>@endif</td>
            <td class="td whitespace-nowrap">@if($o->discount > 0)<span class="font-semibold text-rose-600">{{ money($o->discount) }}</span><p class="text-xs text-slate-400">{{ $o->coupon_code }}</p>@else<span class="text-slate-300">{{ money(0) }}</span>@endif</td>
            <td class="td whitespace-nowrap"><span class="font-bold text-slate-900">{{ money($o->total) }}</span></td>
            <td class="td">@if($refunded)<span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 ring-1 ring-inset ring-rose-600/20">Refunded</span>@else<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">No</span>@endif</td>
            <td class="td"><x-badge :status="$o->status"/></td>
            <td class="td whitespace-nowrap text-sm text-slate-600">{{ $o->created_at->format('d-m-Y') }}<p class="text-xs text-slate-400">{{ $o->created_at->format('H:i:s') }}</p></td>
            <td class="td">@if($mod === 'Automatic')<span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-600">Automatic</span>@elseif($mod)<div class="flex items-center gap-2"><x-avatar :name="$mod" size="h-7 w-7 text-[11px]"/><span class="text-sm font-medium text-slate-700">{{ $mod }}</span></div>@else<span class="text-slate-300">—</span>@endif</td>
            <td class="td"><div class="flex items-center justify-end gap-2"><a href="{{ route('admin.orders.invoice',$o->id) }}" target="_blank" class="ibtn" title="Download invoice">Invoice</a><a href="{{ route('admin.orders.show',$o->id) }}" class="ibtn">Open &rarr;</a></div></td>
        </tr>
    @empty
        <tr><td colspan="11" class="empty">No orders found.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
