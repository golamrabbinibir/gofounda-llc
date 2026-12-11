@extends('layouts.client')
@section('title', 'My LLC — '.config('app.name'))
@section('client')
@include('client.llc._tabs')
<h1 class="text-2xl font-extrabold tracking-tight">My LLC</h1>
<p class="mt-1 text-sm text-slate-500">Your companies, documents and virtual mailbox.</p>

@forelse($orders as $o)
    <a href="{{ route('my-llc.show', $o) }}" class="card mt-4 flex items-center justify-between gap-4 p-5 hover:shadow-md transition">
        <div class="min-w-0">
            <p class="font-bold text-slate-900 truncate">{{ $o->items->first()->title_snapshot }}</p>
            <p class="text-xs text-slate-500">Order {{ $o->order_no }} · {{ $o->statusLabel() }}</p>
        </div>
        <span class="shrink-0 text-sm font-semibold text-brand-700">Open →</span>
    </a>
@empty
    <div class="card mt-6 p-10 text-center">
        <p class="text-3xl">🏢</p>
        <p class="mt-2 font-bold text-slate-900">You have no LLC yet</p>
        <p class="mt-1 text-sm text-slate-500">After you order an LLC package, your company profile and virtual mailbox appear here.</p>
        <a href="{{ route('llc') }}" class="btn-primary mt-5 inline-flex">See LLC packages</a>
    </div>
@endforelse
@endsection
