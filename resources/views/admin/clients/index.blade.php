@extends('layouts.admin')
@section('title','Client list')
@section('content')
@php
    $tabs = ['all' => 'All', 'idle7' => 'No activity 7d', 'idle15' => 'No activity 15d', 'idle30' => 'No activity 30d', 'nodeposit' => 'Never deposited', 'inactive' => 'Inactive'];
    $q = request('q');
@endphp
<div class="flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">Client list</h1>
        <p class="mt-1 text-sm text-slate-500">Every registered account, with wallet balance and last activity.</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.emails.compose',['audience'=>'all']) }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Email all clients</a>
        <a href="{{ route('admin.deposits') }}" class="btn-primary !rounded-lg">Pending deposits</a>
    </div>
</div>

<div class="mt-5 grid grid-cols-2 lg:grid-cols-4 card divide-y lg:divide-y-0 lg:divide-x divide-slate-100 !p-0">
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Clients</p><p class="mt-1 text-2xl font-extrabold">{{ number_format($stats['total']) }}</p><p class="text-xs text-slate-500">{{ $stats['active'] }} active · {{ $stats['inactive'] }} inactive</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Wallets together</p><p class="mt-1 text-2xl font-extrabold">{{ money($stats['wallets']) }}</p><p class="text-xs text-slate-500">Total client balance</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Orders placed</p><p class="mt-1 text-2xl font-extrabold">{{ number_format($stats['orders']) }}</p><p class="text-xs text-slate-500">{{ $stats['open_orders'] }} in progress</p></div>
    <div class="p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Never deposited</p><p class="mt-1 text-2xl font-extrabold">{{ number_format($stats['nodeposit']) }}</p><p class="text-xs text-slate-500">No approved deposit yet</p></div>
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.clients.index', array_filter(['filter' => $key === 'all' ? null : $key, 'q' => $q])) }}"
               class="rounded-full border px-3.5 py-1.5 text-xs font-semibold {{ $filter === $key ? 'border-[#f0782c] bg-[#fdeee3] text-[#d9480f]' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
        <span class="text-xs text-slate-400">{{ $users->total() }} clients</span>
    </div>
    <form method="GET" class="flex gap-2">
        @if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
        <input name="q" value="{{ $q }}" placeholder="Search name, email, ID or phone…" class="input !w-full sm:!w-72">
    </form>
</div>

<div class="mt-4 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Client</th><th class="th">Contact</th><th class="th">Wallet</th><th class="th">Orders</th><th class="th">Status</th><th class="th text-right">Actions</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($users as $u)
        @php
            $initials = collect(preg_split('/\s+/', trim($u->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
            $seen = $u->last_login_at ?? $u->created_at;
        @endphp
        <tr class="hover:bg-slate-50/70">
            <td class="td">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#fdeee3] text-sm font-bold text-[#d9480f]">{{ $initials ?: '?' }}</span>
                    <div class="min-w-0">
                        <a href="{{ route('admin.clients.show',$u) }}" class="block truncate font-semibold text-slate-900 hover:text-[#d9480f]">{{ $u->name }}</a>
                        <p class="text-xs text-slate-400">CL-{{ str_pad($u->id, 4, '0', STR_PAD_LEFT) }}@if($u->role !== 'client') · <span class="capitalize">{{ str_replace('_',' ',$u->role) }}</span>@endif</p>
                        <p class="text-[11px] text-slate-400">{{ $u->last_login_at ? 'Last seen '.$u->last_login_at->diffForHumans() : 'Joined '.$u->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            </td>
            <td class="td"><p class="text-sm text-slate-700">{{ $u->email }}</p><p class="text-xs text-slate-400">{{ $u->phone ?: '—' }}</p></td>
            <td class="td font-bold">{{ money($u->wallet->balance ?? 0) }}</td>
            <td class="td text-slate-600">{{ $u->orders_count }}</td>
            <td class="td"><x-badge :status="$u->status"/></td>
            <td class="td">
                <div class="flex justify-end gap-2">
                    <a href="{{ route('admin.clients.show',$u) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">View</a>
                    <a href="{{ route('admin.emails.compose',['to'=>$u->email]) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Email</a>
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="td py-10 text-center text-slate-400">No clients match this filter.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
