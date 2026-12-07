@extends('layouts.admin')
@section('title','Deposit report')
@section('content')
<div><h1 class="text-2xl font-extrabold tracking-tight">Deposit history report</h1><p class="mt-1 text-sm text-slate-500">Every deposit in the chosen period, with totals by status and payment method.</p></div>

@component('admin.reports._filters', ['from'=>$from,'to'=>$to,'placeholder'=>'Deposit no, client, reference'])
    <div><label class="label">Status</label><select name="status" class="input !w-36"><option value="">All</option>@foreach(['approved','pending','rejected','failed'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div><label class="label">Method</label><select name="method" class="input !w-44"><option value="">All</option>@foreach($methodList as $m)<option value="{{ $m->id }}" @selected((string)request('method')===(string)$m->id)>{{ $m->name }}</option>@endforeach</select></div>
@endcomponent

<div class="mt-4 grid grid-cols-2 lg:grid-cols-4 card divide-y lg:divide-y-0 lg:divide-x divide-slate-100 !p-0">
    @foreach(['approved'=>['Approved','text-emerald-600'],'pending'=>['Pending','text-amber-600'],'rejected'=>['Rejected','text-rose-600']] as $k=>[$l,$c])
        <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $l }} deposits</p><p class="mt-1 text-2xl font-extrabold {{ $c }}">{{ money($sum[$k]->total ?? 0) }}</p><p class="text-xs text-slate-500">{{ $sum[$k]->n ?? 0 }} deposits</p></div>
    @endforeach
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">All in period</p><p class="mt-1 text-2xl font-extrabold">{{ $rows->total() }}</p><p class="text-xs text-slate-500">{{ $from->format('M d') }} – {{ $to->format('M d, Y') }}</p></div>
</div>

@if($byMethod->count())
<div class="mt-4 card !p-5">
    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Approved by payment method</p>
    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($byMethod as $b)
            <div class="rounded-xl bg-slate-50 p-3"><p class="truncate text-sm font-semibold">{{ $methods[$b->payment_method_id]->name ?? 'Removed method' }}</p><p class="text-lg font-extrabold">{{ money($b->total) }}</p><p class="text-xs text-slate-400">{{ $b->n }} deposits</p></div>
        @endforeach
    </div>
</div>
@endif

<div class="mt-4 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Deposit</th><th class="th">Client</th><th class="th">Method</th><th class="th">Amount</th><th class="th">Status</th><th class="th">Reviewed</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($rows as $d)
        <tr class="hover:bg-slate-50/70">
            <td class="td"><p class="font-mono text-sm font-semibold">{{ $d->deposit_no }}</p><p class="text-xs text-slate-400">{{ $d->created_at->format('M d, Y H:i') }}</p></td>
            <td class="td"><p class="text-sm font-medium">{{ $d->user?->name }}</p><p class="text-xs text-slate-400">{{ $d->user?->email }}</p></td>
            <td class="td text-sm">{{ $d->method?->name ?? '—' }}@if($d->user_reference)<p class="max-w-[12rem] truncate text-xs text-slate-400">Ref: {{ $d->user_reference }}</p>@endif</td>
            <td class="td font-bold">{{ money($d->amount) }}</td>
            <td class="td"><x-badge :status="$d->status"/></td>
            <td class="td text-xs text-slate-500">{{ $d->reviewed_at ? $d->reviewed_at->format('M d, H:i') : '—' }}@if($d->admin_note)<p class="max-w-[12rem] truncate text-slate-400">{{ $d->admin_note }}</p>@endif</td>
        </tr>
    @empty
        <tr><td colspan="6" class="td py-10 text-center text-slate-400">No deposits in this period.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
