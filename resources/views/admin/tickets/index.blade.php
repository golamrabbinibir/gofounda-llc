@extends('layouts.admin')
@section('title','Tickets')
@section('content')
<x-page-head title="Support tickets" sub="Questions and problems sent by clients."/>

@include('admin._pills', ['param' => 'status', 'current' => request('status', ''), 'items' => [
    ['', 'All', $counts->sum()],
    ['open', 'Open', $counts['open'] ?? 0],
    ['answered', 'Answered', $counts['answered'] ?? 0],
    ['closed', 'Closed', $counts['closed'] ?? 0],
]])

<div class="mt-4 card divide-y divide-slate-100 !p-0">
@forelse($tickets as $t)
    <a href="{{ route('admin.tickets.show',$t) }}" class="flex items-center gap-4 px-5 py-4 transition hover:bg-slate-50/70">
        <x-avatar :name="$t->user->name" size="h-11 w-11 text-sm"/>
        <div class="min-w-0 flex-1">
            <p class="truncate font-semibold text-slate-900">{{ $t->subject }}</p>
            <p class="mt-0.5 truncate text-xs text-slate-500"><span class="font-mono">{{ $t->ticket_no }}</span> · {{ $t->user->name }} · {{ $t->created_at->diffForHumans() }}</p>
        </div>
        @if($t->priority)<span class="hidden rounded-md px-2 py-1 text-xs font-semibold capitalize sm:inline {{ in_array($t->priority,['high','urgent']) ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600' }}">{{ $t->priority }}</span>@endif
        <x-badge :status="$t->status"/>
    </a>
@empty
    <p class="empty">No tickets found.</p>
@endforelse
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
