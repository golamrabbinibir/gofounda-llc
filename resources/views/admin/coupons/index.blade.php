@extends('layouts.admin')
@section('title','Coupons')
@section('content')
<div class="flex flex-wrap items-start justify-between gap-3">
    <div><h1 class="text-2xl font-extrabold tracking-tight">Coupons</h1><p class="mt-1 text-sm text-slate-500">Discount codes clients can use at checkout.</p></div>
    <a href="{{ route('admin.coupons.create') }}" class="btn-primary !rounded-lg">+ New coupon</a>
</div>

<div class="mt-5 grid grid-cols-2 lg:grid-cols-4 card divide-y lg:divide-y-0 lg:divide-x divide-slate-100 !p-0">
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Coupons</p><p class="mt-1 text-2xl font-extrabold">{{ $stats['total'] }}</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active now</p><p class="mt-1 text-2xl font-extrabold">{{ $stats['active'] }}</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Times used</p><p class="mt-1 text-2xl font-extrabold">{{ $stats['used'] }}</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total discount given</p><p class="mt-1 text-2xl font-extrabold">{{ money($stats['saved']) }}</p></div>
</div>

<div class="mt-5 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Code</th><th class="th">Discount</th><th class="th">Works on</th><th class="th">Used</th><th class="th">Valid</th><th class="th">Status</th><th class="th">On/Off</th><th class="th text-right">Actions</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($coupons as $c)
        @php($st = $c->state())
        <tr class="hover:bg-slate-50/70">
            <td class="td"><p class="font-mono font-bold tracking-wide">{{ $c->code }}</p>@if($c->description)<p class="text-xs text-slate-400">{{ $c->description }}</p>@endif</td>
            <td class="td"><p class="font-semibold">{{ $c->label() }}</p>@if($c->min_order > 0)<p class="text-xs text-slate-400">Min order {{ money($c->min_order) }}</p>@endif</td>
            <td class="td text-sm"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600" title="{{ $c->products->pluck('title')->implode(', ') }}">{{ $c->appliesTo() }}</span></td>
            <td class="td text-sm">{{ $c->used_count }}{{ $c->usage_limit ? ' / '.$c->usage_limit : '' }}<p class="text-xs text-slate-400">Saved {{ money($c->saved ?? 0) }}</p></td>
            <td class="td text-xs text-slate-500">{{ $c->starts_at ? $c->starts_at->format('M d, Y') : 'Now' }} → {{ $c->expires_at ? $c->expires_at->format('M d, Y') : 'No end' }}</td>
            <td class="td"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ['active'=>'bg-emerald-50 text-emerald-600','scheduled'=>'bg-sky-50 text-sky-600','expired'=>'bg-slate-100 text-slate-500','used_up'=>'bg-amber-50 text-amber-600','off'=>'bg-slate-100 text-slate-500'][$st] }}">{{ strtoupper(str_replace('_',' ',$st)) }}</span></td>
            <td class="td"><form method="POST" action="{{ route('admin.coupons.toggle',$c) }}">@csrf<button class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $c->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}"><span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $c->is_active ? 'translate-x-5' : 'translate-x-0.5' }}"></span></button></form></td>
            <td class="td"><div class="flex justify-end gap-2">
                <a href="{{ route('admin.coupons.edit',$c) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                <form method="POST" action="{{ route('admin.coupons.destroy',$c) }}" onsubmit="return confirm('Delete coupon {{ $c->code }}?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button></form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="8" class="td py-10 text-center text-slate-400">No coupons yet. Create your first one.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
