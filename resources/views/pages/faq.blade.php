@extends('layouts.app')
@section('title','FAQ — '.config('app.name'))
@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-14"><h1 class="text-3xl font-extrabold tracking-tight text-center">Frequently asked questions</h1>
<div class="mt-8 space-y-3" x-data="{o:null}">
@forelse($faqs as $f)
<div class="card"><button @click="o = o==={{ $f->id }} ? null : {{ $f->id }}" class="w-full flex justify-between gap-4 text-left px-5 py-4 font-semibold"><span>{{ $f->question }}</span><span x-text="o==={{ $f->id }} ? '−' : '+'"></span></button>
<div x-show="o==={{ $f->id }}" x-cloak x-transition class="px-5 pb-5 text-sm text-slate-600 whitespace-pre-line">{{ $f->answer }}</div></div>
@empty<p class="text-center text-slate-500">No questions yet.</p>@endforelse
</div></div>
@endsection
