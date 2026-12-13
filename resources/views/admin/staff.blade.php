@extends('layouts.admin')
@section('title','Team access')
@section('content')
<div>
    <h1 class="text-2xl font-extrabold tracking-tight">Team access</h1>
    <p class="mt-1 text-sm text-slate-500">Give someone staff access and tick exactly which pages they can open. Admins can open everything except this page.</p>
</div>

<form method="POST" action="{{ route('admin.staff.store') }}" class="mt-5 card !p-0" x-data="{ role: 'staff', all: false }">
    @csrf
    <div class="sec-head"><span class="sec-ico"><x-icon name="plus" class="h-5 w-5"/></span><div><h2>Add team member</h2><p>The person must already have a registered account</p></div></div>
    <div class="space-y-4 p-5">
        <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_12rem]">
            <div><label class="label">Account email</label><input name="email" type="email" required value="{{ old('email') }}" placeholder="name@example.com" class="input"></div>
            <div><label class="label">Role</label><select name="role" x-model="role" class="input"><option value="staff">Staff (limited)</option><option value="admin">Admin (everything)</option></select></div>
        </div>
        @error('email')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <div x-show="role==='staff'" x-cloak>
            <div class="mb-2 flex items-center justify-between"><p class="label !mb-0">What can they open?</p>
                <button type="button" class="text-xs font-semibold text-[#d9480f]" @click="all=!all; $el.closest('form').querySelectorAll('input[name=\'permissions[]\']').forEach(c=>c.checked=all)" x-text="all ? 'Clear all' : 'Select all'"></button></div>
            @include('admin._permission-grid', ['groups'=>$groups,'selected'=>old('permissions',['orders','chat'])])
        </div>
        <p x-show="role==='admin'" x-cloak class="rounded-xl bg-amber-50 p-3 text-sm text-amber-700">Admins can open every page, including refunds and wallet changes. Give this role only to people you fully trust.</p>
        <button class="btn-primary !rounded-lg">Give access</button>
    </div>
</form>

<div class="mt-6 card overflow-x-auto !p-0" x-data="{ open: null }">
<table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Member</th><th class="th">Role</th><th class="th">Can open</th><th class="th">Status</th><th class="th text-right"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach($team as $m)
        @php($locked = $m->role === 'super_admin' || $m->id === auth()->id())
        <tr class="hover:bg-slate-50/70">
            <td class="td"><p class="font-semibold">{{ $m->name }}</p><p class="text-xs text-slate-400">{{ $m->email }}</p></td>
            <td class="td"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold capitalize text-slate-600">{{ str_replace('_',' ',$m->role) }}</span></td>
            <td class="td">
                @if($m->role !== 'staff')<span class="text-sm text-slate-500">Everything</span>
                @else
                    @php($mine = $m->permissions ?? \App\Support\Permissions::DEFAULT_STAFF)
                    <div class="flex max-w-md flex-wrap gap-1">
                        @forelse(array_slice($mine,0,5) as $k)<span class="rounded-md bg-[#fdeee3] px-2 py-0.5 text-[11px] font-semibold text-[#d9480f]">{{ \App\Support\Permissions::ALL[$k][0] ?? $k }}</span>@empty<span class="text-sm text-slate-400">Nothing yet</span>@endforelse
                        @if(count($mine) > 5)<span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">+{{ count($mine)-5 }} more</span>@endif
                    </div>
                @endif
            </td>
            <td class="td"><x-badge :status="$m->status"/></td>
            <td class="td text-right">
                @if($locked)<span class="text-xs text-slate-400">{{ $m->id === auth()->id() ? 'You' : 'Owner' }}</span>
                @else<button type="button" @click="open = open==={{ $m->id }} ? null : {{ $m->id }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit access</button>@endif
            </td>
        </tr>
        @unless($locked)
        <tr x-show="open==={{ $m->id }}" x-cloak class="bg-slate-50/60">
            <td colspan="5" class="px-5 py-5" x-data="{ role: '{{ $m->role }}' }">
                <form method="POST" action="{{ route('admin.staff.update',$m) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <div class="flex flex-wrap items-end gap-3">
                        <div><label class="label">Role</label><select name="role" x-model="role" class="input !w-44"><option value="staff">Staff (limited)</option><option value="admin">Admin (everything)</option></select></div>
                        <div><label class="label">Status</label><select name="status" class="input !w-40"><option value="active" @selected($m->status==='active')>Active</option><option value="suspended" @selected($m->status==='suspended')>Suspended</option></select></div>
                    </div>
                    <div x-show="role==='staff'" x-cloak>
                        <p class="label">What can {{ $m->name }} open?</p>
                        @include('admin._permission-grid', ['groups'=>$groups,'selected'=>$m->permissions ?? \App\Support\Permissions::DEFAULT_STAFF])
                    </div>
                    <p x-show="role==='admin'" x-cloak class="rounded-xl bg-amber-50 p-3 text-sm text-amber-700">Admins can open every page.</p>
                    <div class="flex flex-wrap gap-2">
                        <button class="btn-primary !rounded-lg">Save access</button>
                        <button type="button" @click="open=null" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.staff.destroy',$m) }}" class="mt-3 border-t border-slate-200 pt-3" onsubmit="return confirm('Remove team access for {{ addslashes($m->name) }}?')">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600">Remove from team</button></form>
            </td>
        </tr>
        @endunless
    @endforeach
    </tbody>
</table>
</div>
@endsection
