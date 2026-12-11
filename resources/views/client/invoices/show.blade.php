@extends('layouts.client')
@section('title',$invoice->invoice_no.' — '.config('app.name'))
@section('client')
<a href="{{ route('invoices.index') }}" class="text-sm text-slate-500 hover:underline">← Invoices</a>
<div class="mt-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-extrabold tracking-tight font-mono">{{ $invoice->invoice_no }}</h1>
    <span class="rounded-full px-3 py-1 text-xs font-bold {{ ['unpaid'=>'bg-amber-50 text-amber-700','paid'=>'bg-emerald-50 text-emerald-700','cancelled'=>'bg-slate-100 text-slate-500'][$invoice->status] ?? '' }}">{{ ucfirst($invoice->status) }}</span>
</div>
@if($errors->any())<div class="mt-4 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

<div class="mt-5 card !p-0 overflow-hidden">
    <div class="border-b border-slate-100 px-5 py-4 font-bold">What you are paying for</div>
    @foreach($invoice->items as $it)
        <div class="flex items-center justify-between gap-4 border-b border-slate-50 px-5 py-4 last:border-0">
            <div class="min-w-0"><p class="font-semibold">{{ $it->title }} @if($it->qty>1)<span class="font-normal text-slate-500">× {{ $it->qty }}</span>@endif</p>
            <p class="text-xs text-slate-500">{{ $it->kind === 'download' ? '⬇ Downloadable. You can download it from your order after payment.' : '🛠 Service. We start working after payment.' }}</p></div>
            <p class="font-semibold">{{ money($it->price * $it->qty) }}</p>
        </div>
    @endforeach
    <div class="flex justify-between bg-slate-50 px-5 py-4 text-lg font-extrabold"><span>Total</span><span>{{ money($invoice->total) }}</span></div>
</div>
@if($invoice->note)<div class="mt-4 card p-5 text-sm whitespace-pre-line"><p class="mb-1 font-bold">Note from our team</p>{{ $invoice->note }}</div>@endif
@if($invoice->due_at && $invoice->status==='unpaid')<p class="mt-3 text-sm text-slate-500">Due by {{ $invoice->due_at->format('M d, Y') }}</p>@endif

@if($invoice->status === 'unpaid')
<div class="mt-5 card p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Wallet balance <b class="text-slate-900">{{ money($balance) }}</b></p>
        @if((float) $balance >= (float) $invoice->total)
            <form method="POST" action="{{ route('invoices.pay',$invoice) }}" onsubmit="this.querySelector('button').disabled=true">@csrf<button class="btn-primary btn-brand px-6">Pay {{ money($invoice->total) }} from wallet</button></form>
        @else
            <a href="{{ route('tickets.create') }}" class="btn-primary px-6">Contact support to add balance</a>
        @endif
    </div>
    @if((float) $balance < (float) $invoice->total)<p class="mt-2 text-xs text-rose-600">Your balance is {{ money((float) $invoice->total - (float) $balance) }} short.</p>@endif
</div>
@elseif($invoice->order)
<a href="{{ route('orders.show',$invoice->order_id) }}" class="btn-primary mt-5 inline-flex">Open your order {{ $invoice->order->order_no }}</a>
@endif
@endsection
