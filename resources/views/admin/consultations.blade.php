@extends('layouts.admin')
@section('title','Consultations')
@section('content')
<x-page-head title="Consultation requests" sub="People who asked to talk to the team. Reply by email, then update the status." />
<div class="mt-5 space-y-3">
@forelse($rows as $c)
    <form method="POST" action="{{ route('admin.consultations.update', $c) }}" class="card p-4">
        @csrf @method('PUT')
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="font-semibold text-slate-900">{{ $c->name }} <span class="font-normal text-slate-500">· {{ $c->topic }}</span></p>
                <p class="text-sm text-slate-600"><a class="text-brand-700 underline" href="mailto:{{ $c->email }}">{{ $c->email }}</a>@if($c->phone) · {{ $c->phone }}@endif @if($c->country) · {{ $c->country }}@endif</p>
                @if($c->preferred_time)<p class="text-xs text-slate-500">Best time: {{ $c->preferred_time }}</p>@endif
                @if($c->message)<p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $c->message }}</p>@endif
                <p class="mt-1 text-xs text-slate-400">{{ $c->created_at->format('M d, Y H:i') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select name="status" class="input !w-auto">@foreach(['new','scheduled','done','cancelled'] as $s)<option value="{{ $s }}" @selected($c->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                <input name="admin_note" value="{{ $c->admin_note }}" placeholder="Internal note" class="input !w-56">
                <button class="btn-primary !py-2">Save</button>
            </div>
        </div>
    </form>
@empty
    <div class="card p-10 text-center text-slate-500">No consultation requests yet.</div>
@endforelse
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
