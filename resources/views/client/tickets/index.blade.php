@extends('layouts.client')
@section('title','Support — '.config('app.name'))
@section('client')
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-extrabold tracking-tight">Support & Live Chat</h1><a href="{{ route('tickets.create') }}" class="btn-primary">New ticket</a></div>
<div class="mt-5 rounded-2xl bg-brand-50 border border-brand-100 p-5 text-sm text-brand-900">💬 Need a quick answer? Click the chat bubble at the bottom-right of any page to talk to our team live.</div>
<div class="mt-5 card divide-y divide-slate-100">
@forelse($tickets as $t)<a href="{{ route('tickets.show',$t) }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50"><div><p class="font-semibold">{{ $t->subject }}</p><p class="text-xs text-slate-500">{{ $t->ticket_no }} · {{ $t->created_at->diffForHumans() }}</p></div><x-badge :status="$t->status"/></a>
@empty<p class="px-5 py-12 text-center text-slate-500">No tickets yet.</p>@endforelse</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
