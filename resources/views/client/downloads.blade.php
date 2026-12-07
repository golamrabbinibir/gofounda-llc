@extends('layouts.client')
@section('title','My Downloads — '.config('app.name'))
@section('client')
<h1 class="text-2xl font-extrabold tracking-tight">My Downloads</h1>
<div class="mt-5 card divide-y divide-slate-100">
@forelse($grants as $g)<div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"><div class="min-w-0"><p class="font-semibold truncate">{{ $g->file->original_name }}</p><p class="text-xs text-slate-500">Order {{ $g->order->order_no }} · {{ number_format($g->file->size/1048576,2) }} MB · used {{ $g->downloads_used }}{{ $g->max_downloads ? ' of '.$g->max_downloads : '' }}@if($g->expires_at) · expires {{ $g->expires_at->format('M d, Y') }}@endif</p></div>
@if($g->isUsable())<a href="{{ route('downloads.get',$g) }}" class="btn-primary">Download</a>@else<span class="text-xs font-semibold text-rose-600">{{ $g->is_revoked ? 'Revoked' : 'Expired / limit reached' }}</span>@endif</div>
@empty<p class="px-5 py-12 text-center text-slate-500">Your purchased files will appear here.</p>@endforelse</div>
<div class="mt-4">{{ $grants->links() }}</div>
@endsection
