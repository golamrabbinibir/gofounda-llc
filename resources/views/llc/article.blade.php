@extends('layouts.app')
@section('title', $a['title'].' — '.config('app.name'))
@section('description', $a['excerpt'])
@push('seo')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $a['title'], 'datePublished' => $a['date'], 'description' => $a['excerpt'], 'publisher' => ['@type' => 'Organization', 'name' => config('app.name')]], JSON_UNESCAPED_SLASHES) !!}</script>
@endpush
@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <a href="{{ route('llc.resources') }}" class="text-sm font-medium text-slate-500 hover:text-slate-800">&larr; All resources</a>
    <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight text-slate-900">{{ $a['title'] }}</h1>
    <p class="mt-2 text-sm text-slate-400">{{ \Illuminate\Support\Carbon::parse($a['date'])->format('M d, Y') }} · {{ $a['read'] }} read</p>
    <div class="mt-6 space-y-4 text-lg leading-relaxed text-slate-700">@foreach($a['body'] as $p)<p>{{ $p }}</p>@endforeach</div>
    <p class="mt-8 rounded-xl bg-slate-100 p-4 text-xs text-slate-500">General information only. It is not legal or tax advice. Rules change, so confirm your own case with a qualified professional.</p>
    <div class="mt-8 card p-6 flex flex-wrap items-center justify-between gap-3"><p class="font-semibold">Ready to start your US company?</p><div class="flex gap-2"><a href="{{ route('llc') }}#packages" class="btn-primary">See packages</a><a href="{{ route('llc.consult') }}" class="btn-ghost">Free consultation</a></div></div>
    @if($more->count())
    <h2 class="mt-12 text-xl font-extrabold">Keep reading</h2>
    <ul class="mt-3 space-y-2">@foreach($more as $k => $m)<li><a class="font-medium text-brand-700 hover:underline" href="{{ route('llc.article', $k) }}">{{ $m['title'] }}</a></li>@endforeach</ul>
    @endif
</article>
@endsection
