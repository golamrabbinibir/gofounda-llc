@extends('layouts.client')
@section('title','Notifications — '.config('app.name'))
@section('client')
<h1 class="text-2xl font-extrabold tracking-tight">Notifications</h1>
<div class="mt-5 card divide-y divide-slate-100">
@forelse($items as $n)<a href="{{ $n->link ?: '#' }}" class="block px-5 py-4 hover:bg-slate-50"><p class="font-semibold text-sm">{{ $n->title }}</p>@if($n->body)<p class="text-sm text-slate-600 mt-0.5">{{ \Illuminate\Support\Str::limit($n->body,160) }}</p>@endif<p class="text-xs text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</p></a>
@empty<p class="px-5 py-12 text-center text-slate-500">You're all caught up.</p>@endforelse</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
