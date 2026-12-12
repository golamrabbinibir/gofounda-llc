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
                <p class="text-xs font-semibold {{ ['overdue'=>'text-rose-600','soon'=>'text-amber-600','ok'=>'text-slate-400','done'=>'text-emerald-600','processing'=>'text-sky-600'][$st] }}">{{ $st === 'done' ? 'Done' : ($st === 'processing' ? 'We are processing this' : ($st === 'overdue' ? 'Overdue by '.abs($i->daysLeft()).' day(s)' : $i->daysLeft().' day(s) left')) }}</p></div>
            @if($i->file_path)<a href="{{ route('compliance.file', $i) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14"/></svg>Document</a>@endif
            @if($st === 'processing')<span class="rounded-full bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700">Processing</span>
            @elseif($st !== 'done')
                @if($i->allow_pay && $i->invoice && $i->invoice->status === 'unpaid')<a href="{{ route('invoices.show', $i->invoice) }}" class="btn-primary !py-1.5">Pay bill · {{ money($i->invoice->total) }}</a>@endif
                @if($i->allow_pay && ! $i->invoice)<span class="text-xs text-slate-400">Our team will send the bill</span>@endif
                @if($i->allow_mark)<form method="POST" action="{{ route('compliance.done', $i) }}">@csrf<button class="btn-ghost !py-1.5">Mark done</button></form>@endif
            @endif
        </div>
    </div>
@empty
    <div class="card p-10 text-center text-slate-500">No deadlines yet. They appear here after your LLC is completed.</div>
@endforelse
</div>
<p class="mt-4 text-xs text-slate-500">Need help filing? <a class="font-semibold text-brand-700 underline" href="{{ route('tickets.create') }}">Open a support ticket</a>.</p>
@endsection
