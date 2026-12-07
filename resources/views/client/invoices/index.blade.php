@extends('layouts.client')
@section('title','Invoices — '.config('app.name'))
@section('client')
<h1 class="text-2xl font-extrabold tracking-tight">Invoices</h1>
<p class="mt-1 text-sm text-slate-500">Invoices from our team. Pay from your wallet to get your order.</p>
<div class="mt-5 space-y-3">
    @forelse($invoices as $i)
        <a href="{{ route('invoices.show',$i) }}" class="card flex items-center justify-between gap-4 p-4 hover:shadow-md transition {{ $i->status==='unpaid' ? 'ring-2 ring-brand-300' : '' }}">
            <div class="min-w-0"><p class="font-bold font-mono">{{ $i->invoice_no }}</p><p class="text-xs text-slate-500">{{ $i->items_count }} item{{ $i->items_count>1?'s':'' }} · {{ $i->created_at->format('M d, Y') }}</p></div>
            <div class="flex shrink-0 items-center gap-3"><span class="font-extrabold">{{ money($i->total) }}</span><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ['unpaid'=>'bg-amber-50 text-amber-700','paid'=>'bg-emerald-50 text-emerald-700','cancelled'=>'bg-slate-100 text-slate-500'][$i->status] ?? '' }}">{{ ucfirst($i->status) }}</span></div>
        </a>
    @empty
        <div class="card p-10 text-center text-sm text-slate-500"><p class="text-3xl">🧾</p><p class="mt-2">No invoices yet.</p></div>
    @endforelse
</div>
@endsection
