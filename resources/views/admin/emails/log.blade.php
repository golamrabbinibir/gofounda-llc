@extends('layouts.admin')
@section('title','Email log')
@section('content')
@include('admin.emails._tabs')
<div class="mt-5 card overflow-x-auto !p-0" x-data="{ open:false, src:'', subj:'' }">
    <table class="min-w-full">
        <thead><tr class="border-b border-slate-100"><th class="th">Sent</th><th class="th">To</th><th class="th">Subject</th><th class="th">Type</th><th class="th">Status</th><th class="th text-right"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($logs as $l)
            <tr class="hover:bg-slate-50/70">
                <td class="td text-xs text-slate-500 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($l->created_at)->format('M d, H:i') }}</td>
                <td class="td text-sm">{{ $l->to }}</td>
                <td class="td text-sm font-medium">{{ $l->subject }}</td>
                <td class="td text-xs text-slate-500">{{ ($l->template ?? null) ? str_replace('_',' ',$l->template) : '—' }}</td>
                <td class="td"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $l->status==='sent' ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}" @if($l->error ?? null) title="{{ $l->error }}" @endif>{{ strtoupper($l->status) }}</span>@if($l->error ?? null)<p class="mt-1 max-w-xs truncate text-[11px] text-rose-500">{{ $l->error }}</p>@endif</td>
                <td class="td text-right"><button type="button" @click="open=true;subj=@js($l->subject);src='{{ route('admin.emails.log.show',$l->id) }}'" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">View</button></td>
            </tr>
        @empty
            <tr><td colspan="6" class="td py-10 text-center text-slate-400">No emails yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" @keydown.escape.window="open=false" @click.self="open=false">
        <div class="flex h-[88vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3"><p class="truncate font-bold" x-text="subj"></p><button @click="open=false" class="text-2xl leading-none text-slate-400 hover:text-slate-700">&times;</button></div>
            <iframe :src="open ? src : ''" sandbox class="h-full w-full flex-1"></iframe>
        </div>
    </div>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
<p class="mt-3 text-xs text-slate-400">If your .env uses <code>MAIL_MAILER=log</code>, emails are not delivered to real inboxes. They are only saved here and in storage/logs. Switch to SMTP to deliver them.</p>
@endsection
