@extends('layouts.client')
@section('title', 'Refer & earn')
@section('client')
<x-page-head title="Refer & earn" sub="Invite a friend. When they place their first order, you get wallet credit." />
<div class="card mt-5 p-6" x-data="{ copied: false }">
    <p class="text-sm text-slate-500">Your invite link</p>
    <div class="mt-2 flex flex-wrap gap-2">
        <input readonly value="{{ $link }}" class="input flex-1 min-w-[14rem] font-mono" onclick="this.select()">
        <button type="button" class="btn-primary" @click="navigator.clipboard.writeText('{{ $link }}'); copied = true; setTimeout(() => copied = false, 1800)" x-text="copied ? 'Copied!' : 'Copy link'"></button>
    </div>
    <p class="mt-3 text-sm text-slate-600">Your code: <b class="font-mono">{{ $code }}</b> · Reward: <b>{{ money($bonus) }}</b> wallet credit per friend @if($welcome > 0), and your friend gets {{ money($welcome) }}@endif.</p>
</div>
<div class="card mt-5 overflow-x-auto">
    <table class="min-w-full"><thead><tr class="border-b border-slate-100"><th class="th">Friend</th><th class="th">Joined</th><th class="th">Reward</th></tr></thead><tbody class="divide-y divide-slate-100">
    @forelse($invited as $u)
        <tr><td class="td font-medium">{{ $u->name }}</td><td class="td text-slate-500">{{ $u->created_at->format('M d, Y') }}</td><td class="td">{{ $u->referral_rewarded ? '✅ Earned' : '⏳ Waiting for first order' }}</td></tr>
    @empty
        <tr><td colspan="3" class="td py-8 text-center text-slate-400">No invited friends yet.</td></tr>
    @endforelse
    </tbody></table>
</div>
@endsection
