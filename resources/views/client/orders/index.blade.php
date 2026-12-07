@extends('layouts.client')
@section('title', (\App\Support\Site::isLlc() ? 'Order History' : 'My Orders').' — '.config('app.name'))
@section('client')
@php
$llc = \App\Support\Site::isLlc();
$company = fn ($o) => optional($o->responses->first(fn ($r) => in_array(strtolower($r->label), ['preferred llc name', 'company name', 'business name'])))->value ?: '—';
$kind = fn ($o) => $o->items->first()->title_snapshot ?? '—';
@endphp
<div class="flex flex-wrap items-center justify-between gap-3">
  <h1 class="text-2xl font-extrabold tracking-tight">{{ $llc ? 'Order History / Receipts' : 'My Orders' }}</h1>
  <form method="GET"><select name="status" onchange="this.form.submit()" class="input !w-auto"><option value="">All statuses</option>@foreach(\App\Models\Order::STATUSES as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>@endforeach</select></form>
</div>

{{-- Phone: one card per order --}}
<div class="mt-5 space-y-3 md:hidden">
@forelse($orders as $o)
  <div class="card p-4">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="font-semibold text-slate-900 truncate">{{ $company($o) }}</p>
        <a href="{{ route('orders.show',$o) }}" class="text-sm font-semibold text-brand-700">#{{ $o->order_no }}</a>
        <p class="mt-0.5 text-sm text-slate-600 line-clamp-2">{{ $kind($o) }}</p>
      </div>
      <x-badge :status="$o->status"/>
    </div>
    <div class="mt-3 flex items-center justify-between text-sm">
      <span class="text-slate-500">{{ $o->created_at->format('M d, Y') }}</span>
      <span class="font-bold">{{ money($o->total) }}</span>
    </div>
    <a href="{{ route('orders.receipt',$o) }}" target="_blank" class="mt-3 flex items-center justify-center gap-2 rounded-xl border border-brand-200 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">🧾 View receipt</a>
  </div>
@empty
  <div class="card p-8 text-center text-slate-500">No orders yet.</div>
@endforelse
</div>

{{-- Desktop: table --}}
<div class="mt-5 card overflow-x-auto hidden md:block">
<table class="min-w-full divide-y divide-slate-100">
<thead><tr><th class="th">Company name</th><th class="th">Order no.</th><th class="th">Order type</th><th class="th">Amount</th><th class="th text-center">Receipt</th><th class="th">Order date</th><th class="th">Status</th></tr></thead>
<tbody class="divide-y divide-slate-100">
@forelse($orders as $o)
<tr class="hover:bg-slate-50">
  <td class="td font-semibold text-slate-900">{{ $company($o) }}</td>
  <td class="td"><a class="font-semibold text-brand-600" href="{{ route('orders.show',$o) }}">{{ $o->order_no }}</a></td>
  <td class="td text-slate-600">{{ $kind($o) }}</td>
  <td class="td font-semibold">{{ money($o->total) }}</td>
  <td class="td text-center"><a href="{{ route('orders.receipt',$o) }}" target="_blank" title="View receipt" class="inline-grid h-9 w-9 place-items-center rounded-lg bg-brand-50 text-lg hover:bg-brand-100">🧾</a></td>
  <td class="td text-slate-500">{{ $o->created_at->format('M d, Y') }}</td>
  <td class="td"><x-badge :status="$o->status"/></td>
</tr>
@empty
<tr><td colspan="7" class="td text-center py-12 text-slate-500">No orders yet.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
