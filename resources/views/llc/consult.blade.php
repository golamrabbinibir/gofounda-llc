@extends('layouts.app')
@section('title', 'Book a free consultation — '.config('app.name'))
@section('description', 'Talk to our team about your US LLC, EIN, business bank account or compliance. Free, no obligation.')
@section('content')
@include('llc._hero', ['eyebrow' => '📞 Free consultation', 'title' => 'Talk to our team', 'sub' => 'Tell us about your plan. We reply by email within one business day with a time that suits you.'])
<div class="max-w-2xl mx-auto px-4 sm:px-6 mt-8">
    <form method="POST" action="{{ route('llc.consult.store') }}" class="card p-6 grid gap-4 sm:grid-cols-2">
        @csrf
        <div><label class="label">Full name *</label><input name="name" value="{{ old('name', auth()->user()?->name) }}" required class="input"></div>
        <div><label class="label">Email *</label><input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required class="input"></div>
        <div><label class="label">Phone / WhatsApp</label><input name="phone" value="{{ old('phone') }}" class="input"></div>
        <div><label class="label">Country</label><input name="country" value="{{ old('country') }}" class="input"></div>
        <div><label class="label">Topic *</label><select name="topic" class="input">@foreach(['LLC formation','Business bank account','EIN / ITIN / tax','Compliance','Other'] as $t)<option @selected(old('topic') === $t)>{{ $t }}</option>@endforeach</select></div>
        <div><label class="label">Best time (with your time zone)</label><input name="preferred_time" value="{{ old('preferred_time') }}" class="input" placeholder="e.g. weekdays 4-6 pm GMT+6"></div>
        <div class="sm:col-span-2"><label class="label">What would you like to discuss?</label><textarea name="message" rows="4" class="input">{{ old('message') }}</textarea></div>
        @if($errors->any())<p class="sm:col-span-2 text-sm text-rose-600">{{ $errors->first() }}</p>@endif
        <div class="sm:col-span-2"><button class="btn-primary">Request consultation</button><p class="mt-2 text-xs text-slate-500">Never send passwords or card numbers in this form.</p></div>
    </form>
</div>
@endsection
