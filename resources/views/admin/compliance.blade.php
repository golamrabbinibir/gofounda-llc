@extends('layouts.admin')
@section('title','Compliance reminders')
@section('content')
<x-page-head title="Compliance reminders" sub="Yearly deadlines for LLC clients. They are added automatically when an LLC order is completed, and you can add more. Clients are reminded 30, 7 and 1 day before, and on the due date." />

<form method="POST" action="{{ route('admin.compliance.store') }}" class="card mt-5 grid gap-3 p-5 sm:grid-cols-6">
    @csrf
    <div><label class="label">Order number</label><input name="order_no" value="{{ old('order_no') }}" required class="input"></div>
    <div><label class="label">Type</label><select name="type" class="input">@foreach($types as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div class="sm:col-span-2"><label class="label">Title</label><input name="title" value="{{ old('title') }}" required class="input" placeholder="e.g. Wyoming annual report"></div>
    <div><label class="label">Due date</label><input type="date" name="due_date" value="{{ old('due_date') }}" required class="input"></div>
    <div class="flex items-end"><button class="btn-primary w-full justify-center">Add</button></div>
    @if($errors->any())<p class="sm:col-span-6 text-sm text-rose-600">{{ $errors->first() }}</p>@endif
</form>

<div class="card mt-5 overflow-x-auto"><table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Client</th><th class="th">Item</th><th class="th">Due</th><th class="th">Status</th><th class="th text-right">Actions</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($items as $i)
        @php($st = $i->state())
        <tr>
            <td class="td"><p class="font-medium">{{ $i->user?->name }}</p><p class="text-xs text-slate-400">{{ $i->order?->order_no }}</p></td>
            <td class="td">{{ $i->title }}<p class="text-xs text-slate-400">{{ $types[$i->type] ?? $i->type }}</p></td>
            <td class="td">{{ $i->due_date->format('M d, Y') }}</td>
            <td class="td"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ['overdue'=>'bg-rose-50 text-rose-600','soon'=>'bg-amber-50 text-amber-600','ok'=>'bg-slate-100 text-slate-500','done'=>'bg-emerald-50 text-emerald-600'][$st] }}">{{ strtoupper($st) }}</span></td>
            <td class="td"><div class="flex justify-end gap-2">
                @if($st !== 'done')<form method="POST" action="{{ route('admin.compliance.done', $i) }}">@csrf<button class="btn-ghost !py-1.5">Done</button></form>@endif
                <form method="POST" action="{{ route('admin.compliance.destroy', $i) }}" onsubmit="return confirm('Delete this reminder?')">@csrf @method('DELETE')<button class="btn-danger !py-1.5">Delete</button></form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5" class="td py-10 text-center text-slate-400">No reminders yet.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
