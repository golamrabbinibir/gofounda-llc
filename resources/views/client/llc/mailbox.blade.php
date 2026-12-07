@extends('layouts.client')
@section('title', 'Premium Mailbox — '.config('app.name'))
@section('client')
@php $unreadMail = $mail->whereNull('read_at')->count(); @endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="text-2xl font-extrabold tracking-tight">📬 Premium Mailbox</h1>
    <p class="mt-1 text-sm text-slate-500">Mail that arrives at your US address is scanned and added here by our team.</p></div>
    @if($unreadMail)<span class="rounded-full bg-rose-500 px-3 py-1 text-xs font-bold text-white">{{ $unreadMail }} new</span>@endif
</div>

<div class="mt-5 space-y-3">
    @forelse($mail as $m)
        <div class="card p-4 {{ $m->read_at ? '' : 'ring-2 ring-brand-300' }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold text-slate-900">{{ $m->title }}@if(! $m->read_at) <span class="ml-1 rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white">NEW</span>@endif</p>
                    <p class="text-xs text-slate-500">{{ $m->sender ? 'From '.$m->sender.' · ' : '' }}Received {{ optional($m->received_at)->format('M d, Y') }} · {{ $orders[$m->order_id]->items->first()->title_snapshot ?? '' }}</p>
                    @if($m->note)<p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ $m->note }}</p>@endif
                </div>
                <div class="flex shrink-0 gap-2">
                    @if($m->file_path)<a href="{{ route('my-llc.mail.download', [$m->order_id, $m]) }}" class="btn-primary !py-1.5 !px-3 text-sm">Open scan</a>@endif
                    @if(! $m->read_at)<form method="POST" action="{{ route('my-llc.mail.read', [$m->order_id, $m]) }}">@csrf<button class="btn-outline !py-1.5 !px-3 text-sm">Mark read</button></form>@endif
                </div>
            </div>
        </div>
    @empty
        <div class="card p-10 text-center text-sm text-slate-500"><p class="text-3xl">📭</p><p class="mt-2">No mail yet. When something arrives for you, you will get a notification and it will show up here.</p></div>
    @endforelse
</div>
@endsection
