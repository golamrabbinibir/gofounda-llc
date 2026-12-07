@extends('layouts.app')
@section('hide_footer_cta', '1')
@section('title', 'LLC Cost Calculator — '.config('app.name'))
@section('description', 'See the real cost of your US LLC: our service fee, the state filing fee and the yearly state cost, shown separately.')
@section('content')
@include('llc._hero', ['eyebrow' => '🧮 Free tool', 'title' => 'LLC cost calculator', 'sub' => 'Our service fee and the government fee are shown separately, so you see exactly what you pay and why.'])
<div class="max-w-3xl mx-auto px-4 sm:px-6 mt-8" x-data="calc()">
    <div class="card grid gap-4 p-6 sm:grid-cols-2">
        <div><label class="label">Package</label>
            <select x-model.number="pkg" class="input">@foreach($packages as $p)<option value="{{ $p->price }}">{{ $p->title }} ({{ money($p->price) }})</option>@endforeach</select></div>
        <div><label class="label">State</label>
            <select x-model="state" class="input"><option value="">Choose a state</option>@foreach($fees as $n => $f)<option value="{{ $n }}" @selected($pick === $n)>{{ $n }}</option>@endforeach</select></div>
    </div>
    <div class="card mt-5 p-6" x-show="state" x-cloak>
        <dl class="space-y-3 text-sm">
            <div class="flex justify-between"><dt class="text-slate-600">Our service fee</dt><dd class="font-bold" x-text="fmt(pkg)"></dd></div>
            <div class="flex justify-between"><dt class="text-slate-600">State filing fee (government)</dt><dd class="font-bold" x-text="fmt(fees[state])"></dd></div>
            <div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-bold text-slate-900">Total today</dt><dd class="text-xl font-extrabold text-brand-700" x-text="fmt(pkg + (fees[state] || 0))"></dd></div>
        </dl>
        <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
            <p class="font-semibold">Typical yearly state cost after the first year</p>
            <p class="mt-1" x-text="annual[state] !== undefined ? (annual[state] === 0 ? '$0, no yearly state fee for most small companies' : '≈ ' + fmt(annual[state]) + ' per year') : 'Varies by state. We confirm it before we file.'"></p>
        </div>
        <p class="mt-3 text-xs text-slate-500">Registered agent renewal and tax filings are separate. Government fees change, so we confirm the current amount before filing. Estimate only.</p>
        <a href="{{ route('llc') }}#packages" class="btn-primary mt-4">Choose this package</a>
    </div>
</div>
<script>
function calc(){ return {
    pkg: {{ (float) ($packages->first()->price ?? 0) }}, state: @json($pick),
    fees: @json($fees), annual: @json($annual),
    fmt(n){ return '$' + Number(n || 0).toLocaleString(undefined, {maximumFractionDigits: 2}); }
}}
</script>
@endsection
