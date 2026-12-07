@extends('layouts.app')
@section('title','Pricing — '.config('app.name'))
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
<div class="text-center max-w-2xl mx-auto"><h1 class="text-4xl font-extrabold tracking-tight">Simple, transparent pricing</h1><p class="mt-3 text-slate-500">Pay from your wallet. No hidden fees.</p></div>
@if(\App\Support\Site::hasLlc())
<h2 class="mt-12 text-xl font-bold">LLC Formation Packages</h2>
<div class="mt-5 grid md:grid-cols-3 gap-6">
@forelse($llc as $i => $p)
<div class="card p-7 flex flex-col {{ $i===1 ? 'ring-2 ring-brand-500 shadow-xl shadow-brand-500/10' : '' }}">
@if($i===1)<span class="self-start rounded-full bg-brand-600 text-white text-xs font-semibold px-3 py-1 mb-3">Most popular</span>@endif
<h3 class="text-lg font-bold">{{ $p->title }}</h3><p class="mt-1 text-sm text-slate-500">{{ $p->short_description }}</p>
<p class="mt-4 text-4xl font-extrabold">{{ money($p->price) }}</p><p class="text-xs text-slate-500">{{ $p->processing_time }}</p>
<ul class="mt-5 space-y-2 text-sm flex-1">@foreach($p->features ?? [] as $f)<li class="flex gap-2"><span class="text-emerald-500">✓</span>{{ $f }}</li>@endforeach</ul>
<a href="{{ route('products.show',$p) }}" class="mt-6 {{ $i===1 ? 'btn-primary' : 'btn-ghost' }} justify-center">Buy now</a></div>
@empty<p class="text-slate-500">No packages yet.</p>@endforelse</div>
@endif
@if($services->count())<h2 class="mt-14 text-xl font-bold">Business Services</h2><div class="mt-5 grid sm:grid-cols-2 lg:grid-cols-4 gap-5">@foreach($services as $p)<x-product-card :product="$p"/>@endforeach</div>@endif
</div>
@endsection
