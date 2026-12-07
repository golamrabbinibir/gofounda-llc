@extends('layouts.admin')
@section('title','Custom Invoices')
@section('content')
<div class="flex flex-wrap items-start justify-between gap-3">
    <div><h1 class="text-2xl font-extrabold tracking-tight">Custom Invoices</h1><p class="mt-1 text-sm text-slate-500">Send a client an invoice with your own items and prices. They pay from their wallet and get an order.</p></div>
    <a href="{{ route('admin.invoices.create') }}" class="btn-primary !rounded-lg">+ New invoice</a>
</div>
<div class="mt-5 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Invoice</th><th class="th">Client</th><th class="th">Items</th><th class="th">Total</th><th class="th">Status</th><th class="th">Date</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($invoices as $i)
        <tr class="hover:bg-slate-50/70">
            <td class="td font-mono font-bold">{{ $i->invoice_no }}</td>
            <td class="td"><p class="font-semibold">{{ $i->user->name }}</p><p class="text-xs text-slate-400">{{ $i->user->email }}</p></td>
            <td class="td text-sm">{{ $i->items_count }}</td>
            <td class="td font-semibold">{{ money($i->total) }}</td>
            <td class="td"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ['unpaid'=>'bg-amber-50 text-amber-700','paid'=>'bg-emerald-50 text-emerald-700','cancelled'=>'bg-slate-100 text-slate-500'][$i->status] ?? 'bg-slate-100 text-slate-500' }}">{{ ucfirst($i->status) }}</span></td>
            <td class="td text-xs text-slate-500">{{ $i->created_at->format('M d, Y') }}</td>
            <td class="td text-right"><a href="{{ route('admin.invoices.show',$i) }}" class="text-sm font-semibold text-brand-600">View</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="td py-12 text-center text-slate-500">No invoices yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
