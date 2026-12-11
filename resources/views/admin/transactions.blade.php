@extends('layouts.admin')
@section('title','Transactions')
@section('content')
<x-page-head title="Transactions" sub="Every wallet movement: deposits, purchases, refunds and manual changes.">
    <x-slot:actions>
        <form method="GET" class="flex flex-wrap gap-2">
            <div class="searchbox"><x-icon name="doc"/><input name="q" value="{{ request('q') }}" placeholder="TXN id or email" class="input !w-52"></div>
            <select name="type" onchange="this.form.submit()" class="input !w-auto"><option value="">All types</option>@foreach(['deposit','purchase','refund','admin_credit','admin_debit'] as $t)<option value="{{ $t }}" @selected(request('type')===$t)>{{ ucwords(str_replace('_',' ',$t)) }}</option>@endforeach</select>
            <a href="{{ route('admin.transactions.export', request()->query()) }}" class="ibtn !py-2.5">Export CSV</a>
        </form>
    </x-slot:actions>
</x-page-head>

@if(count($mismatch))
<div class="mt-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><span class="text-lg">⚠</span><div><b>Ledger mismatch detected</b> on wallet IDs: {{ implode(', ',$mismatch) }}. Investigate immediately.</div></div>
@else
<div class="mt-5 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 text-sm text-emerald-800"><span class="grid h-7 w-7 place-items-center rounded-full bg-emerald-500 text-white"><x-icon name="check" class="h-4 w-4"/></span><span><b>Ledger check passed.</b> Every wallet balance equals its credits minus debits.</span></div>
@endif

<div class="mt-4 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr><th class="th">Transaction</th><th class="th">Client</th><th class="th">Type</th><th class="th text-right">Amount</th><th class="th text-right">Balance after</th><th class="th">Note</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($tx as $t)
        <tr>
            <td class="td"><p class="font-mono text-[12.5px] font-semibold text-slate-700">{{ $t->txn_id }}</p><p class="text-xs text-slate-400">{{ $t->created_at->format('M d, Y · H:i') }}</p>@if($t->paid_via)<p class="text-xs font-semibold text-slate-500">Paid via {{ $t->paid_via }} · {{ $t->payment_ref }}</p>@endif</td>
            <td class="td"><div class="flex items-center gap-2.5"><x-avatar :name="$t->user->name" size="h-8 w-8 text-xs"/><span class="text-sm font-medium">{{ $t->user->name }}</span></div></td>
            <td class="td"><span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-semibold capitalize text-slate-600">{{ str_replace('_',' ',$t->type) }}</span></td>
            <td class="td text-right"><span class="font-bold {{ $t->direction==='credit'?'text-emerald-600':'text-rose-600' }}">{{ $t->direction==='credit'?'+':'−' }}{{ money($t->amount) }}</span></td>
            <td class="td text-right text-slate-500">{{ money($t->balance_after) }}</td>
            <td class="td max-w-[16rem] truncate text-xs text-slate-500">{{ $t->note }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">No transactions found.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $tx->links() }}</div>
@endsection
