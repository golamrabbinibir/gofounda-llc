@extends('layouts.admin')
@section('title',$ticket->ticket_no)
@section('content')
<x-page-head :title="$ticket->subject" :back="['Tickets', route('admin.tickets.index')]" :sub="$ticket->ticket_no.' · '.$ticket->user->name.' ('.$ticket->user->email.')'">
    <x-slot:actions>@if($ticket->order)<a class="ibtn" href="{{ route('admin.orders.show',$ticket->order->id) }}">Order {{ $ticket->order->order_no }}</a>@endif<x-badge :status="$ticket->status"/></x-slot:actions>
</x-page-head>

<div class="mt-6 max-w-3xl space-y-4">
@foreach($ticket->replies as $r)
    @php $team = $r->user->isStaffOrAdmin(); @endphp
    <div class="flex gap-3 {{ $team ? 'flex-row-reverse' : '' }}">
        <x-avatar :name="$r->user->name" size="h-10 w-10 text-sm"/>
        <div class="max-w-[85%] rounded-2xl p-4 {{ $team ? 'bg-[#fdeee3] rounded-tr-sm' : 'bg-white rounded-tl-sm shadow-sm' }}">
            <p class="mb-1.5 text-xs text-slate-500"><b class="text-slate-700">{{ $r->user->name }}</b>@if($team) <span class="rounded bg-white/70 px-1.5 text-[10px] font-bold uppercase text-[#d9480f]">Team</span>@endif · {{ $r->created_at->format('M d, H:i') }}</p>
            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $r->body }}</p>
        </div>
    </div>
@endforeach
    <form method="POST" action="{{ route('admin.tickets.reply',$ticket) }}" class="card space-y-3 !p-5">@csrf
        <label class="label">Your reply</label>
        <textarea name="message" rows="4" required class="input" placeholder="Write your reply to the client…"></textarea>
        <div class="flex flex-wrap items-center justify-between gap-3"><label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="close" value="1" class="h-4 w-4"> Close ticket after replying</label><button class="btn-primary btn-brand">Send reply</button></div>
    </form>
</div>
@endsection
