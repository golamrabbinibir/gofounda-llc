@extends('layouts.app')
@section('hide_footer_cta', '1')
@section('title', 'LLC Guides & Resources — '.config('app.name'))
@section('description', 'Plain-language guides for non-US founders: forming an LLC, getting an EIN, opening a US bank account and staying compliant.')
@section('content')
@include('llc._hero', ['eyebrow' => '📚 Resources', 'title' => 'Guides for global founders', 'sub' => 'Short, plain-language answers to the questions we hear most.'])
<section class="max-w-5xl mx-auto px-4 sm:px-6 mt-10 grid gap-5 sm:grid-cols-2">
    @foreach($articles as $slug => $a)
    <a href="{{ route('llc.article', $slug) }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lg">
        <p class="text-xs font-semibold text-slate-400">{{ \Illuminate\Support\Carbon::parse($a['date'])->format('M d, Y') }} · {{ $a['read'] }} read</p>
        <h2 class="mt-2 text-lg font-extrabold leading-snug text-slate-900 group-hover:text-brand-700">{{ $a['title'] }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ $a['excerpt'] }}</p>
        <span class="mt-3 inline-block text-sm font-semibold text-brand-700">Read →</span>
    </a>
    @endforeach
</section>
@endsection
