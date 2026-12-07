@extends('layouts.app')
@section('title', $s['name'].' — '.config('app.name'))
@section('description', $s['short'])
@push('seo')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $s['faq'])], JSON_UNESCAPED_SLASHES) !!}</script>
@endpush
@section('content')
@include('llc._hero', ['eyebrow' => $s['icon'].' Service', 'title' => $s['name'], 'sub' => $s['short']])
<div class="max-w-5xl mx-auto px-4 sm:px-6 mt-10 grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="card p-6 space-y-3 text-slate-700 leading-relaxed">@foreach($s['body'] as $p)<p>{{ $p }}</p>@endforeach</div>
        <div class="card p-6">
            <h2 class="text-lg font-bold">How it works</h2>
            <ol class="mt-4 space-y-3">@foreach($s['steps'] as $i => $t)<li class="flex gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-50 font-bold text-brand-700">{{ $i + 1 }}</span><span class="pt-1 text-sm text-slate-700">{{ $t }}</span></li>@endforeach</ol>
        </div>
        <div class="card p-6">
            <h2 class="text-lg font-bold">Common questions</h2>
            <div class="mt-3 divide-y divide-slate-100">@foreach($s['faq'] as [$q, $a])<div class="py-3"><p class="font-semibold text-slate-900">{{ $q }}</p><p class="mt-1 text-sm text-slate-600">{{ $a }}</p></div>@endforeach</div>
        </div>
    </div>
    <aside class="space-y-4">
        <div class="card p-6">
            @if($product)
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Available now</p>
                <h3 class="mt-1 font-bold">{{ $product->title }}</h3>
                <p class="mt-1 text-2xl font-extrabold">{{ money($product->price) }}</p>
                <a href="{{ route('products.show', $product) }}" class="btn-primary mt-4 w-full justify-center">View & order</a>
            @else
                <h3 class="font-bold">Included in our packages</h3>
                <p class="mt-1 text-sm text-slate-600">This is part of our LLC packages, or we can add it for you. Ask us and we will quote it.</p>
                <a href="{{ route('llc') }}#packages" class="btn-primary mt-4 w-full justify-center">See LLC packages</a>
            @endif
            <a href="{{ route('llc.consult') }}" class="btn-ghost mt-2 w-full justify-center">Ask a question</a>
        </div>
        <div class="card p-6"><h3 class="font-bold">Other services</h3><ul class="mt-3 space-y-2 text-sm">@foreach($others as $k => $o)<li><a class="font-medium text-brand-700 hover:underline" href="{{ route('llc.service', $k) }}">{{ $o['icon'] }} {{ $o['name'] }}</a></li>@endforeach</ul></div>
    </aside>
</div>
@endsection
