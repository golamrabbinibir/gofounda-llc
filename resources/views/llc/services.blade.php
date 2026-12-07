@extends('layouts.app')
@section('hide_footer_cta', '1')
@section('title', 'LLC Services: EIN, Registered Agent, Compliance — '.config('app.name'))
@section('description', 'Everything your US company needs: EIN, ITIN, registered agent, operating agreement, annual compliance and BOI reporting.')
@section('content')
@include('llc._hero', ['eyebrow' => '🧾 Our services', 'title' => 'Everything your US company needs', 'sub' => 'From the first filing to every yearly deadline. Clear steps, clear prices, one dashboard.'])
@php
    $frames = [['bg-amber-100','text-amber-900','bg-amber-50'], ['bg-emerald-100','text-emerald-900','bg-emerald-50'], ['bg-sky-100','text-sky-900','bg-sky-50'], ['bg-pink-100','text-pink-900','bg-pink-50'], ['bg-violet-100','text-violet-900','bg-violet-50'], ['bg-orange-100','text-orange-900','bg-orange-50']];
    $emoji = fn ($t) => match (true) {
        str_contains(strtolower($t), 'agent') => '📬', str_contains(strtolower($t), 'ein') => '🧾', str_contains(strtolower($t), 'annual') => '📅', str_contains(strtolower($t), 'itin') => '🪪',
        str_contains(strtolower($t), 'bank') => '🏦', str_contains(strtolower($t), 'stripe'), str_contains(strtolower($t), 'payment'), str_contains(strtolower($t), 'gateway') => '💳',
        str_contains(strtolower($t), 'address') => '📍', str_contains(strtolower($t), 'boi') => '🛡️', default => '✨',
    };
@endphp
@if($orderable->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-12">
    <div class="text-center"><h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Order a service</h2><p class="mt-1 text-slate-500">Need only one thing? Order it on its own, no package needed.</p></div>
    @foreach($orderable as $group)
    @php($fr = $frames[$loop->index % 6])
    <div class="mt-12 text-center"><span class="inline-flex rounded-full {{ $fr[0] }} px-4 py-1.5 text-xs font-bold uppercase tracking-widest {{ $fr[1] }}">{{ $group['name'] }}</span></div>
    <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($group['items'] as $p)
        <div class="flex flex-col rounded-[2rem] {{ $fr[0] }} p-1.5 transition hover:-translate-y-1">
            <div class="flex flex-1 flex-col rounded-[1.6rem] bg-white p-6">
                <div class="flex items-center justify-between"><span class="grid h-12 w-12 place-items-center rounded-2xl {{ $fr[2] }} text-2xl">{{ $emoji($p->title) }}</span>@if($p->processing_time)<span class="rounded-full {{ $fr[2] }} px-3 py-1 text-xs font-semibold {{ $fr[1] }}">{{ $p->processing_time }}</span>@endif</div>
                <h4 class="mt-5 text-xl font-extrabold leading-snug tracking-tight text-slate-900">{{ $p->title }}</h4>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $p->short_description }}</p>
                <div class="mt-5 flex items-end gap-1.5"><span class="text-4xl font-extrabold tracking-tight text-slate-900">{{ money($p->price) }}</span><span class="mb-1.5 text-xs font-medium text-slate-400">one-time</span></div>
                @if($p->features)<ul class="mt-5 flex-1 space-y-2.5 border-t border-slate-100 pt-5 text-sm text-slate-700">@foreach(array_slice($p->features, 0, 4) as $f)<li class="flex gap-2.5"><span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center rounded-full bg-emerald-100 text-[10px] font-bold text-emerald-700">✓</span>{{ $f }}</li>@endforeach</ul>@else<div class="flex-1"></div>@endif
                <a href="{{ route('products.show', $p) }}" class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-brand-700 to-violet-600 px-6 py-3 text-sm font-bold text-white shadow-md transition hover:opacity-90">Order now <span aria-hidden="true">→</span></a>
            </div>
        </div>
        @endforeach
    </div>
    @endforeach
</section>
@endif
@endsection
