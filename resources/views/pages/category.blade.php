@extends('layouts.app')
@section('title', $cat->name.' — '.config('app.name'))
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <nav class="text-sm text-slate-500 mb-4"><a href="{{ route('home') }}" class="hover:underline">Home</a> / <a href="{{ route('categories') }}" class="hover:underline">Categories</a> / <span class="text-slate-800">{{ $cat->name }}</span></nav>
    <div class="flex items-center gap-3"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-2xl">{{ $cat->icon ?: '📦' }}</span><div><h1 class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $cat->name }}</h1><p class="text-slate-500">{{ $products->count() }} {{ \Illuminate\Support\Str::plural('item', $products->count()) }}</p></div></div>
    @if($products->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-14 text-center text-slate-500">Nothing in this category yet.</div>
    @else
        <div class="mt-8 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">@foreach($products as $p)<x-product-card :product="$p"/>@endforeach</div>
    @endif
    @if($others->count())
    <div class="mt-12"><p class="text-sm font-semibold text-slate-500">Other categories</p>
        <div class="mt-3 flex flex-wrap gap-2">@foreach($others as $o)<a href="{{ $o->publicUrl() }}" class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:border-brand-300 hover:text-brand-700">{{ $o->icon }} {{ $o->name }}</a>@endforeach</div></div>
    @endif
</div>
@endsection
