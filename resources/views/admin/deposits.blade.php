@extends('layouts.admin')
@section('title','Deposits')
@section('content')
<x-page-head title="Wallet deposits" sub="Review money clients sent. Approving credits their wallet right away."/>

<div class="mt-5 grid gap-4 sm:grid-cols-3">
    <x-stat label="Waiting for review" :value="money($by['pending']->total ?? 0)" :caption="($by['pending']->n ?? 0).' deposits'" icon="clock" tone="amber"/>
    <x-stat label="Approved" :value="money($by['approved']->total ?? 0)" :caption="($by['approved']->n ?? 0).' deposits'" icon="check" tone="emerald"/>
    <x-stat label="Rejected" :value="money($by['rejected']->total ?? 0)" :caption="($by['rejected']->n ?? 0).' deposits'" icon="swap" tone="rose"/>
</div>

@include('admin._pills', ['param' => 'status', 'current' => request('status', ''), 'items' => [
    ['', 'All', $by->sum('n')],
    ['pending', 'Pending', $by['pending']->n ?? 0],
    ['approved', 'Approved', $by['approved']->n ?? 0],
    ['rejected', 'Rejected', $by['rejected']->n ?? 0],
]])

<div class="mt-4 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr><th class="th">Deposit</th><th class="th">Client</th><th class="th">Method</th><th class="th">Amount</th><th class="th">Reference</th><th class="th">Status</th><th class="th text-right"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($deposits as $d)
        <tr>
            <td class="td"><p class="font-mono text-[13px] font-bold text-slate-800">{{ $d->deposit_no }}</p><p class="text-xs text-slate-400">{{ $d->created_at->format('M d, Y · H:i') }}</p></td>
            <td class="td"><div class="flex items-center gap-2.5"><x-avatar :name="$d->user->name"/><div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $d->user->name }}</p><p class="truncate text-xs text-slate-400">{{ $d->user->email }}</p></div></div></td>
            <td class="td text-sm text-slate-700">{{ $d->method->name }}@if(!empty($d->meta['order']))<p class="mt-0.5 text-xs font-bold text-[#d9480f]">Order: {{ $d->meta['order']['title'] ?? '' }}{{ !empty($d->meta['order']['label']) ? ' · '.$d->meta['order']['label'] : '' }}{{ !empty($d->meta['order']['state']) ? ' ('.$d->meta['order']['state'].')' : '' }}</p><p class="text-[11px] text-slate-400">Approving also creates the order</p>@endif</td>
            <td class="td"><span class="font-bold text-slate-900">{{ money($d->amount) }}</span>@if($d->currency==='BDT')<p class="text-xs text-slate-400">৳{{ number_format($d->original_amount,2) }} @ {{ $d->rate }}</p>@endif</td>
            <td class="td text-xs text-slate-600"><span class="break-all">{{ $d->user_reference ?: '—' }}</span> @if($d->proof_file)<a class="ml-1 font-semibold text-[#d9480f]" href="{{ route('admin.deposits.proof',$d) }}">View proof</a>@endif</td>
            <td class="td"><x-badge :status="$d->status"/></td>
            <td class="td">@if($d->status==='pending')
                <div class="flex items-center justify-end gap-2">
                    <form method="POST" action="{{ route('admin.deposits.approve',$d) }}" onsubmit="return confirm('Approve and credit {{ money($d->amount) }}?')">@csrf<button class="btn-primary btn-brand !py-2 !text-[13px]">Approve</button></form>
                    <form method="POST" action="{{ route('admin.deposits.reject',$d) }}" class="flex gap-1.5">@csrf<input name="note" placeholder="Reason" class="input !w-28 !py-2"><button class="ibtn danger">Reject</button></form>
                </div>@endif</td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty">No deposits found.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $deposits->links() }}</div>
@endsection
