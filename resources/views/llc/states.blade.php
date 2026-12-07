@extends('layouts.app')
@section('hide_footer_cta', '1')
@section('title', 'US State Guides for LLC Formation — '.config('app.name'))
@section('description', 'Compare Wyoming, Delaware, New Mexico, Florida and Texas for your US LLC: yearly cost, privacy, speed and who each state is best for.')
@section('content')
@include('llc._hero', ['eyebrow' => '🗺️ State guides', 'title' => 'Which state is best for your LLC?', 'sub' => 'Compare the most popular states side by side, then read the full guide for each one.'])

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-10">
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($states as $slug => $s)
        <a href="{{ route('llc.state', $slug) }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lg">
            <div class="text-3xl">{{ $s['icon'] }}</div>
            <h2 class="mt-3 text-xl font-extrabold text-slate-900 group-hover:text-brand-700">{{ $s['name'] }} LLC</h2>
            <p class="text-sm font-semibold text-brand-700">{{ $s['tag'] }}</p>
            <p class="mt-2 text-sm text-slate-600">{{ $s['best_for'] }}</p>
            <p class="mt-4 text-xs text-slate-500">State filing fee <b class="text-slate-900">${{ number_format($fees[$s['name']] ?? 0) }}</b> · Yearly: {{ $s['annual'] }}</p>
            <span class="mt-3 inline-block text-sm font-semibold text-brand-700">Read the guide →</span>
        </a>
        @endforeach
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-14">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Side-by-side comparison</h2>
    <div class="card mt-5 overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead><tr class="border-b border-slate-100"><th class="th">&nbsp;</th>@foreach($states as $s)<th class="th">{{ $s['name'] }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
                <tr><td class="td font-semibold">State filing fee</td>@foreach($states as $s)<td class="td">${{ number_format($fees[$s['name']] ?? 0) }}</td>@endforeach</tr>
                <tr><td class="td font-semibold">Yearly cost</td>@foreach($states as $s)<td class="td">{{ $s['annual'] }}</td>@endforeach</tr>
                <tr><td class="td font-semibold">State income tax</td>@foreach($states as $s)<td class="td">{{ $s['state_tax'] }}</td>@endforeach</tr>
                <tr><td class="td font-semibold">Privacy</td>@foreach($states as $s)<td class="td">{{ $s['privacy'] }}</td>@endforeach</tr>
                <tr><td class="td font-semibold">Typical speed</td>@foreach($states as $s)<td class="td">{{ $s['speed'] }}</td>@endforeach</tr>
                <tr><td class="td font-semibold">Best for</td>@foreach($states as $s)<td class="td">{{ $s['best_for'] }}</td>@endforeach</tr>
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-slate-500">Fees and rules change. We confirm the current government fee before we file. This is general information, not legal or tax advice.</p>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-14 text-center">
    <p class="text-slate-600">Not sure which state fits? Talk to us, it is free.</p>
    <a href="{{ route('llc.consult') }}" class="btn-primary mt-3 px-6 py-3">Book a free consultation</a>
</section>
@endsection
