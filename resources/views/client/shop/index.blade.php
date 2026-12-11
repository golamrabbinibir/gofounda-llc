@extends('layouts.client')
@section('title', 'Shop — '.config('app.name'))
@section('client')
<h1 class="text-2xl font-extrabold tracking-tight">Shop</h1>
<p class="mt-1 text-sm text-slate-500">Extra services for your business. Pay by account balance, crypto or card.</p>

<div class="mt-6 grid gap-5 md:grid-cols-2">
  <div class="card flex flex-col p-6">
    <div class="grid h-12 w-12 place-items-center rounded-xl bg-brand-50 text-2xl">📶</div>
    <h2 class="mt-4 text-lg font-bold">US Mobile Number (eSIM)</h2>
    <p class="mt-1 text-sm text-slate-500">A real US number on an eSIM. Choose your plan, pick the state and ZIP code, use it anywhere in the world. Renew any time.</p>
    <ul class="mt-4 flex-1 space-y-2 text-sm">
      @foreach($esims as $p)
      <li class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2"><span><b>{{ str_replace('US eSIM Number - ', '', $p->title) }}</b><span class="block text-xs text-slate-500">{{ $p->short_description }}</span></span><span class="shrink-0 text-right text-xs text-slate-500">from<b class="block text-sm text-slate-900">{{ money($p->plans->min('price') ?? $p->price) }}</b></span></li>
      @endforeach
    </ul>
    <p class="mt-3 text-xs text-slate-400">Durations: 1 month, 6 months, 1 year</p>
    <a href="{{ route('shop.esim') }}" class="btn-primary mt-4 w-full justify-center py-3">Choose your number plan →</a>
  </div>

  <div class="card flex flex-col p-6">
    <div class="grid h-12 w-12 place-items-center rounded-xl bg-brand-50 text-2xl">🌐</div>
    <h2 class="mt-4 text-lg font-bold">Business Website</h2>
    <p class="mt-1 text-sm text-slate-500">A professional website for your business, designed and built by our team. Pick a package below.</p>
    <p class="mt-4 flex-1 text-sm text-slate-500">3 packages, from <b class="text-slate-900">{{ money($web->min('price')) }}</b>.</p>
    <a href="#website-packages" class="btn-ghost mt-4 w-full justify-center py-3">See website packages ↓</a>
  </div>
</div>

<h2 id="website-packages" class="mt-10 text-xl font-extrabold tracking-tight">Business website packages</h2>
<p class="mt-1 text-sm text-slate-500">After you order, tell us about your business and what you want on the site. We build it and send it for your approval.</p>
<div class="mt-5 grid gap-5 lg:grid-cols-3">
  @foreach($web as $p)
  <div class="card relative flex flex-col p-6 {{ $p->is_featured ? 'ring-2 ring-brand-500' : '' }}">
    @if($p->is_featured)<span class="absolute -top-3 left-6 rounded-full bg-brand-700 px-3 py-1 text-xs font-bold text-white">★ Most popular</span>@endif
    <h3 class="text-lg font-bold">{{ $p->title }}</h3>
    <p class="mt-1 text-sm text-slate-500">{{ $p->short_description }}</p>
    <p class="mt-4 text-3xl font-extrabold tracking-tight">{{ money($p->price) }}</p>
    @if($p->processing_time)<p class="text-xs text-slate-400">Delivery: {{ $p->processing_time }}</p>@endif
    <ul class="mt-4 flex-1 space-y-2 text-sm text-slate-700">@foreach($p->features ?? [] as $f)<li class="flex gap-2"><span class="text-emerald-600">✓</span>{{ $f }}</li>@endforeach</ul>
    <a href="{{ route('products.show', $p) }}" class="btn-primary mt-5 w-full justify-center py-3">Get started →</a>
  </div>
  @endforeach
</div>
@endsection
