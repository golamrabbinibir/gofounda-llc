@extends('layouts.client')
@section('title','New ticket — '.config('app.name'))
@section('client')
<h1 class="text-2xl font-extrabold tracking-tight">New support ticket</h1>
<form method="POST" action="{{ route('tickets.store') }}" class="mt-5 card p-6 space-y-4 max-w-2xl">@csrf
<div><label class="label">Subject</label><input name="subject" value="{{ old('subject') }}" required class="input"></div>
<div class="grid sm:grid-cols-2 gap-4"><div><label class="label">Related order (optional)</label><select name="order_id" class="input"><option value="">None</option>@foreach($orders as $o)<option value="{{ $o->id }}" @selected((int)request('order')===$o->id)>{{ $o->order_no }}</option>@endforeach</select></div>
<div><label class="label">Priority</label><select name="priority" class="input"><option value="normal">Normal</option><option value="low">Low</option><option value="high">High</option></select></div></div>
<div><label class="label">Message</label><textarea name="message" rows="6" required class="input">{{ old('message') }}</textarea></div>
<button class="btn-primary">Submit ticket</button></form>
@endsection
