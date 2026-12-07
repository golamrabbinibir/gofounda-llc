@extends('layouts.app')
@section('title', 'Start your LLC — '.config('app.name'))
@section('content')
@include('llc._start-shell', ['step' => 1])
<div class="max-w-5xl mx-auto px-4 sm:px-6 mt-6 pb-16 grid gap-6 lg:grid-cols-3"
     x-data="{ fees: {{ json_encode($states) }}, state: @js(old('state', $intent['state'] ?? '')), price: {{ (float) $product->price }}, get fee() { return this.state ? this.fees[this.state] : null } }">
    <form method="POST" action="{{ route('llc.start.details', $product) }}" class="card p-6 sm:p-7 lg:col-span-2 space-y-5">
        @csrf
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Tell us about your business</h1>
            <p class="mt-1 text-sm text-slate-500">Three quick questions. You will send the rest of the details after payment.</p>
        </div>
        @if(request()->boolean('cancelled'))<div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Card payment was cancelled. You can try again below.</div>@endif
        @if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
        <div>
            <label class="label">Preferred LLC name</label>
            <input name="llc_name" value="{{ old('llc_name', $intent['llc_name'] ?? '') }}" required maxlength="120" class="input" placeholder="e.g. Sunrise Digital LLC">
        </div>
        <div>
            <label class="label">Business category</label>
            <select name="category" required class="input">
                <option value="">Select a category</option>
                @foreach($categories as $c)<option value="{{ $c }}" @selected(old('category', $intent['category'] ?? '') === $c)>{{ $c }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="label">State of formation</label>
            <select name="state" x-model="state" required class="input">
                <option value="">Select a state</option>
                @foreach($states as $name => $fee)<option value="{{ $name }}">{{ $name }} — ${{ $fee }} state fee</option>@endforeach
            </select>
            <p class="mt-1.5 text-xs text-slate-500">The state fee goes to the state government and is added to your total.</p>
        </div>
        <button class="btn-primary w-full sm:w-auto">Continue →</button>
    </form>
    @include('llc._start-summary')
</div>
@endsection
