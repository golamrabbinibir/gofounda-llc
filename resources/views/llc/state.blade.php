@extends('layouts.app')
@section('title', $s['name'].' LLC Formation Guide — '.config('app.name'))
@section('description', $s['intro'])
@section('content')
@include('llc._hero', ['eyebrow' => $s['icon'].' '.$s['tag'], 'title' => $s['name'].' LLC formation', 'sub' => $s['intro']])

<div class="max-w-5xl mx-auto px-4 sm:px-6 mt-10 grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="card p-6">
            <h2 class="text-lg font-bold">Who is {{ $s['name'] }} best for?</h2>
            <p class="mt-2 text-slate-600">{{ $s['best_for'] }}</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="card p-6"><h3 class="font-bold text-emerald-700">Advantages</h3><ul class="mt-3 space-y-2 text-sm text-slate-700">@foreach($s['pros'] as $x)<li class="flex gap-2"><span class="font-bold text-emerald-600">✓</span>{{ $x }}</li>@endforeach</ul></div>
            <div class="card p-6"><h3 class="font-bold text-amber-700">Things to know</h3><ul class="mt-3 space-y-2 text-sm text-slate-700">@foreach($s['cons'] as $x)<li class="flex gap-2"><span class="font-bold text-amber-600">!</span>{{ $x }}</li>@endforeach</ul></div>
        </div>
        <div class="card p-6">
            <h2 class="text-lg font-bold">What happens after you order</h2>
            <div class="mt-4">@include('partials.llc-tracker', ['step' => 0])</div>
        </div>
    </div>
    <aside class="space-y-4">
        <div class="card p-6">
            <h3 class="font-bold">At a glance</h3>
            <dl class="mt-3 space-y-3 text-sm">
                <div><dt class="text-slate-500">State filing fee</dt><dd class="font-bold text-slate-900">${{ number_format($fee ?? 0) }}</dd></div>
                <div><dt class="text-slate-500">Yearly cost</dt><dd class="font-semibold">{{ $s['annual'] }}</dd></div>
                <div><dt class="text-slate-500">State income tax</dt><dd class="font-semibold">{{ $s['state_tax'] }}</dd></div>
                <div><dt class="text-slate-500">Privacy</dt><dd class="font-semibold">{{ $s['privacy'] }}</dd></div>
                <div><dt class="text-slate-500">Typical speed</dt><dd class="font-semibold">{{ $s['speed'] }}</dd></div>
            </dl>
            <a href="{{ route('llc') }}#packages" class="btn-primary mt-5 w-full justify-center">Form my {{ $s['name'] }} LLC</a>
            <p class="mt-2 text-center text-xs text-slate-500">Pick your package, then choose {{ $s['name'] }} when you order.</p>
        </div>
        <div class="card p-6"><h3 class="font-bold">Compare other states</h3><ul class="mt-3 space-y-2 text-sm">@foreach($others as $k => $o)<li><a class="font-medium text-brand-700 hover:underline" href="{{ route('llc.state', $k) }}">{{ $o['icon'] }} {{ $o['name'] }}</a></li>@endforeach</ul></div>
    </aside>
</div>
<p class="max-w-5xl mx-auto px-4 sm:px-6 mt-6 text-xs text-slate-500">Fees and rules change. We confirm the current government fee before we file. This is general information, not legal or tax advice.</p>
@endsection
