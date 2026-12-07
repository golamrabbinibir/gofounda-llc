@extends('layouts.app')
@section('title', 'Categories — '.config('app.name'))
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Categories</h1>
    <p class="mt-1 text-slate-500">Choose a category to see everything inside it.</p>
    @if($cats->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-14 text-center text-slate-500">No categories yet.</div>
    @else
    <div class="mt-8 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
        @foreach($cats as $c)
            <a href="{{ $c->publicUrl() }}" class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 transition hover:border-brand-300 hover:shadow-lg hover:-translate-y-0.5">
                <span class="grid h-12 w-12 sm:h-14 sm:w-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-50 to-violet-50 text-2xl sm:text-3xl">{{ $c->icon ?: '📦' }}</span>
                <h2 class="mt-3 font-bold text-slate-900 leading-snug group-hover:text-brand-700">{{ $c->name }}</h2>
                <p class="mt-1 text-xs text-slate-500">{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('item', $c->products_count) }}@if($c->from_price !== null) · from {{ money($c->from_price) }}@endif</p>
                <span class="mt-3 text-sm font-semibold text-brand-600">Open →</span>
            </a>
        @endforeach
    </div>
    @endif
</div>
@endsection
