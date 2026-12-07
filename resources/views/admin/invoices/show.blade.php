@extends('layouts.admin')
@section('title',$invoice->invoice_no)
@section('content')
<a href="{{ route('admin.invoices.index') }}" class="text-sm text-slate-500 hover:underline">← Invoices</a>
<div class="mt-2 flex flex-wrap items-start justify-between gap-3">
    <div><h1 class="text-2xl font-extrabold tracking-tight font-mono">{{ $invoice->invoice_no }}</h1><p class="text-sm text-slate-500">For {{ $invoice->user->name }} · {{ $invoice->user->email }}</p></div>
    <span class="rounded-full px-3 py-1 text-xs font-bold {{ ['unpaid'=>'bg-amber-50 text-amber-700','paid'=>'bg-emerald-50 text-emerald-700','cancelled'=>'bg-slate-100 text-slate-500'][$invoice->status] ?? '' }}">{{ ucfirst($invoice->status) }}</span>
</div>
<div class="mt-5 card !p-0 overflow-hidden">
    @foreach($invoice->items as $it)
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 last:border-0">
            <div class="min-w-0"><p class="font-semibold">{{ $it->title }} @if($it->qty>1)<span class="font-normal text-slate-500">× {{ $it->qty }}</span>@endif</p>
            <p class="text-xs text-slate-500">{{ $it->kind === 'download' ? '⬇ Downloadable' : '🛠 Service' }}@if($it->original_name) · {{ $it->original_name }}@endif</p></div>
            <p class="font-semibold">{{ money($it->price * $it->qty) }}</p>
        </div>
    @endforeach
    <div class="flex justify-between bg-slate-50 px-5 py-4 font-bold"><span>Total</span><span>{{ money($invoice->total) }}</span></div>
</div>
@if($invoice->note)<div class="mt-4 card p-5 text-sm whitespace-pre-line">{{ $invoice->note }}</div>@endif
<div class="mt-4 flex flex-wrap gap-3">
    @if($invoice->order)<a href="{{ route('admin.orders.show',$invoice->order_id) }}" class="btn-primary">Open order {{ $invoice->order->order_no }}</a>@endif
    @if($invoice->status === 'unpaid')<form method="POST" action="{{ route('admin.invoices.cancel',$invoice) }}" onsubmit="return confirm('Cancel this invoice?')">@csrf<button class="btn-outline">Cancel invoice</button></form>@endif
</div>
@endsection
