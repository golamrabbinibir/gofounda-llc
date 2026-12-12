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
    <p class="mt-1 text-sm text-slate-500">Need a professional website for your business? Tell us what you need on WhatsApp. We talk, agree the details and price, and our team builds it for you.</p>
    <p class="mt-4 flex-1 text-sm text-slate-500">WhatsApp: <b class="text-slate-900">+1 415 867 3625</b></p>
    <a href="https://wa.me/14158673625?text={{ rawurlencode('Hi, I want a website for my business.') }}" target="_blank" rel="noopener" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#25D366] py-3 font-bold text-white hover:brightness-95">
      <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current" aria-hidden="true"><path d="M20.5 3.5A11.8 11.8 0 0 0 12 0C5.4 0 .1 5.3.1 11.9c0 2.1.6 4.1 1.6 5.9L0 24l6.4-1.7a11.9 11.9 0 0 0 5.6 1.4c6.6 0 11.9-5.3 11.9-11.9 0-3.2-1.2-6.2-3.4-8.3zM12 21.7a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.8 1 1-3.7-.2-.4a9.8 9.8 0 1 1 8.4 4.7zm5.4-7.3c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.1c-.2-.5-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1 2.9 1.2 3.1c.1.2 2.100 3.200 5.100 4.500 1.900.8 2.600.9 3.500.8.600-.1 1.700-.7 2-1.400.2-.7.2-1.200.2-1.400-.1-.1-.3-.2-.6-.3z"/></svg>
      Chat on WhatsApp</a>
  </div>
</div>
@endsection
