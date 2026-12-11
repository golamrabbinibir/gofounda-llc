@extends('layouts.client')
@section('title', 'Compliance')
@section('client')
<x-page-head title="Compliance calendar" sub="Your yearly deadlines. We remind you by email and notification before each one." />
<div class="mt-5 space-y-3">
@forelse($items as $i)
    @php($st = $i->state())
    <div class="card flex flex-wrap items-center justify-between gap-3 p-4">
        <div class="min-w-0">
            <p class="font-semibold text-slate-900">{{ $i->title }}</p>
            <p class="text-xs text-slate-500">{{ \App\Models\ComplianceItem::TYPES[$i->type] ?? $i->type }}@if($i->order) · <b class="text-slate-700">{{ $i->order->companyName() }}</b> · Order {{ $i->order->order_no }}@endif @if($i->notes) · {{ $i->notes }}@endif</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right"><p class="text-sm font-bold">{{ $i->due_date->format('M d, Y') }}</p>
                <p class="text-xs font-semibold {{ ['overdue'=>'text-rose-600','soon'=>'text-amber-600','ok'=>'text-slate-400','done'=>'text-emerald-600'][$st] }}">{{ $st === 'done' ? 'Done' : ($st === 'overdue' ? 'Overdue by '.abs($i->daysLeft()).' day(s)' : $i->daysLeft().' day(s) left') }}</p></div>
            @if($i->invoice && $i->invoice->status === 'unpaid')<a href="{{ route('invoices.show', $i->invoice) }}" class="btn-primary !py-1.5">Pay bill · {{ money($i->price) }}</a>
            @elseif($i->invoice && $i->invoice->status === 'paid')<span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">Paid</span>
            @elseif($st !== 'done')<form method="POST" action="{{ route('compliance.bill', $i) }}">@csrf<button class="btn-primary !py-1.5">Pay</button></form>
            <form method="POST" action="{{ route('compliance.done', $i) }}">@csrf<button class="btn-ghost !py-1.5">Mark done</button></form>@endif
        </div>
    </div>
@empty
    <div class="card p-10 text-center text-slate-500">No deadlines yet. They appear here after your LLC is completed.</div>
@endforelse
</div>
<p class="mt-4 text-xs text-slate-500">Need help filing? <a class="font-semibold text-brand-700 underline" href="{{ route('tickets.create') }}">Open a support ticket</a>.</p>
@endsection
