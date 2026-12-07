@extends('layouts.client')
@section('title',$ticket->ticket_no.' — '.config('app.name'))
@section('client')
<a href="{{ route('tickets.index') }}" class="text-sm text-slate-500 hover:underline">← Support</a>
<div class="flex flex-wrap items-center justify-between gap-3 mt-1"><h1 class="text-2xl font-extrabold tracking-tight">{{ $ticket->subject }}</h1><x-badge :status="$ticket->status"/></div>
<div class="mt-5 space-y-4">@foreach($ticket->replies as $r)<div class="card p-5 {{ $r->user->isStaffOrAdmin() ? 'border-brand-200 bg-brand-50/40' : '' }}"><p class="text-xs text-slate-500 mb-2"><strong>{{ $r->user->isStaffOrAdmin() ? 'Support' : 'You' }}</strong> · {{ $r->created_at->format('M d, H:i') }}</p><p class="text-sm whitespace-pre-line">{{ $r->body }}</p></div>@endforeach</div>
@if($ticket->status!=='closed')<form method="POST" action="{{ route('tickets.reply',$ticket) }}" class="mt-5 card p-5 space-y-3">@csrf<textarea name="message" rows="4" required class="input" placeholder="Write a reply…"></textarea><button class="btn-primary">Send reply</button></form>@else<p class="mt-5 text-sm text-slate-500">This ticket is closed.</p>@endif
@endsection
