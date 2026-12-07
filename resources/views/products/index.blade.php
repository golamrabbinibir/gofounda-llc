@extends('layouts.app')
@section('title', $title.' — '.config('app.name'))
@if(($group ?? null) === 'digital')
@section('hide_footer_cta', '1')
@endif
@section('content')
<section class="bg-gradient-to-b from-white to-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $title }}</h1>
        <p class="mt-2 text-slate-500">{{ $products->total() }} result{{ $products->total()===1?'':'s' }}</p>
    </div>
</section>
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <div>
        @if($products->isEmpty())
            <div class="card p-12 text-center text-slate-500">Nothing found. Try different filters.</div>
        @else
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">@foreach($products as $p)<x-product-card :product="$p"/>@endforeach</div>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</div>
@endsection
