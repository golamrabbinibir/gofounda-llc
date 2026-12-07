@extends('layouts.app')
@section('title', 'Track your order — '.config('app.name'))
@section('description', 'Check the progress of your LLC order with your order number and email.')
@section('content')
@include('llc._hero', ['eyebrow' => '📍 Order tracking', 'title' => 'Track your order', 'sub' => 'Enter your order number and the email you registered with.'])
<div class="max-w-2xl mx-auto px-4 sm:px-6 mt-8">
    <form method="POST" action="{{ route('llc.track.lookup') }}" class="card p-6 grid gap-4 sm:grid-cols-2">
        @csrf
        <div><label class="label">Order number</label><input name="order_no" value="{{ old('order_no') }}" required class="input" placeholder="e.g. ORD-1234"></div>
        <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email') }}" required class="input"></div>
        @error('order_no')<p class="sm:col-span-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        <div class="sm:col-span-2"><button class="btn-primary">Check status</button></div>
    </form>

    @if($order)
    @php($isLlc = $order->isLlc())
    <div class="card mt-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-2"><div><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Order</p><p class="text-lg font-extrabold">{{ $order->order_no }}</p></div><x-badge :status="$order->status" /></div>
        <p class="mt-2 text-sm text-slate-500">{{ $order->items->pluck('title_snapshot')->filter()->implode(', ') }} · placed {{ $order->created_at->format('M d, Y') }}</p>
        @if($isLlc)
            <div class="mt-5">@include('partials.llc-tracker', ['step' => $order->status === 'completed' ? 8 : $order->llcStep()])</div>
        @endif
        <p class="mt-4 text-xs text-slate-500">For documents and messages, <a class="font-semibold text-brand-700 underline" href="{{ route('login') }}">sign in to your dashboard</a>.</p>
    </div>
    @endif
</div>
@endsection
