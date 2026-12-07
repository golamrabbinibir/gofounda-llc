@extends('layouts.client')
@section('title', $companyName.' — '.config('app.name'))
@section('client')
@php
    $step = $order->llcStep();
    $pct = (int) round(min($step, 8) >= 8 ? 100 : (max($step - 1, 0) / 7) * 100);
@endphp

<a href="{{ route('orders.show', $order) }}" class="text-sm text-slate-500 hover:underline">← Order {{ $order->order_no }}</a>

<div class="mt-3 rounded-3xl p-6 sm:p-8 text-white shadow-lg" style="background:linear-gradient(120deg,#6d2689,#9b3dbd 55%,#e63e66)">
    <div class="flex flex-wrap gap-2">
        <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-semibold">{{ $step === 8 ? 'Active company' : 'Formation in progress' }}</span>
        <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-semibold">Payment complete</span>
    </div>
    <h1 class="mt-3 text-2xl sm:text-4xl font-extrabold tracking-tight">{{ $companyName }}</h1>
    <p class="mt-1 text-white/85">USA LLC{{ $state ? ' · '.$state : '' }}</p>
    @if($order->completed_at)<p class="text-sm text-white/70">Formed: {{ $order->completed_at->format('M d, Y') }}</p>@endif
    <div class="mt-5">
        <div class="flex justify-between text-sm font-semibold"><span>Formation progress</span><span>{{ $pct }}%</span></div>
        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-white/25"><div class="h-full rounded-full bg-white" style="width:{{ $pct }}%"></div></div>
    </div>
</div>

<div class="mt-5 grid grid-cols-2 gap-3">
    @foreach([[$services->count(),'Plan services'],[$docs->count(),'LLC documents']] as [$n,$l])
        <div class="card p-4"><p class="text-2xl font-extrabold text-brand-700">{{ $n }}</p><p class="text-xs text-slate-500">{{ $l }}</p></div>
    @endforeach
</div>

@if($step < 8)
<div class="card mt-5 p-5 sm:p-6"><h2 class="font-bold text-lg">Formation steps</h2><div class="mt-5">@include('partials.llc-tracker', ['step' => $step])</div></div>
@endif

@if($services->count())
<div class="card mt-5 p-5 sm:p-6">
    <h2 class="font-bold text-lg">Plan services</h2>
    <div class="mt-4 grid sm:grid-cols-2 gap-3">
        @foreach($services as $s)
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="font-semibold text-slate-900">{{ $s['title'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $s['note'] }}</p>
                <span class="mt-2 inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $s['done'] ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $s['done'] ? 'Completed' : 'In progress' }}</span>
            </div>
        @endforeach
    </div>
</div>
@endif

<a href="{{ route('documents.index') }}" class="card mt-5 flex items-center justify-between gap-3 p-5 transition hover:shadow-md">
    <span><span class="font-bold">📄 Completed Documents</span><span class="block text-xs text-slate-500">Articles, EIN letter, Operating Agreement and other files from our team</span></span>
    <span class="flex shrink-0 items-center gap-2 text-sm font-semibold text-brand-700">@if($docs->count())<span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-bold">{{ $docs->count() }}</span>@endif View all →</span>
</a>

@if($mbOrders->isNotEmpty())
<a href="{{ route('mailbox.index') }}" class="card mt-5 flex items-center justify-between gap-3 p-5 hover:shadow-md transition">
    <span><span class="font-bold">📬 Premium Mailbox</span><span class="block text-xs text-slate-500">Mail that arrives at your US address</span></span>
    <span class="flex items-center gap-2 text-sm font-semibold text-brand-700">@if($mbUnread)<span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $mbUnread }} new</span>@endif Open →</span>
</a>
@else
<div class="card mt-5 p-5 sm:p-6 text-center">
    <p class="text-3xl">📬</p>
    <h2 class="mt-1 font-bold text-lg">Premium Mailbox</h2>
    <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Get a US address for your company and read all your mail online. Our team scans every letter into your dashboard.</p>
    <a href="{{ route('category', 'us-address-services') }}" class="btn-primary mt-4 inline-flex">Get a US address &amp; mailbox</a>
</div>
@endif
@endsection
