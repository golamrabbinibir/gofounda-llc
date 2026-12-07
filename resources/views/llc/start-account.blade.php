@extends('layouts.app')
@section('title', 'Create your account — '.config('app.name'))
@section('content')
@include('llc._start-shell', ['step' => 2])
<div class="max-w-5xl mx-auto px-4 sm:px-6 mt-6 pb-16 grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('llc.account.store', $product) }}" class="card p-6 sm:p-7 lg:col-span-2 space-y-5" x-data="{show:false}">
        @csrf
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Create your account</h1>
            <p class="mt-1 text-sm text-slate-500">You will use it to track your LLC, send documents and download your files.</p>
        </div>
        @if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
        <div><label class="label">Full name</label><input name="name" value="{{ old('name') }}" required class="input" autocomplete="name"></div>
        <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email') }}" required class="input" autocomplete="email"></div>
        <div>
            <label class="label">Password</label>
            <div class="relative"><input :type="show ? 'text' : 'password'" name="password" required class="input pr-16" autocomplete="new-password"><button type="button" @click="show=!show" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500" x-text="show ? 'Hide' : 'Show'"></button></div>
            <p class="mt-1 text-xs text-slate-500">At least 8 characters with letters and numbers.</p>
        </div>
        <label class="flex items-start gap-2 text-sm text-slate-600"><input type="checkbox" name="terms" value="1" class="mt-1 rounded border-slate-300" required> <span>I agree to the <a href="{{ url('/terms') }}" target="_blank" class="font-semibold text-brand-700 underline">Terms</a> and <a href="{{ url('/privacy') }}" target="_blank" class="font-semibold text-brand-700 underline">Privacy Policy</a>.</span></label>
        <button class="btn-primary w-full sm:w-auto">Create account & continue →</button>
        <p class="text-sm text-slate-500">Already have an account? <a href="{{ route('login', ['email' => old('email')]) }}" onclick="" class="font-semibold text-brand-700 underline">Log in</a></p>
    </form>
    @include('llc._start-summary')
</div>
@endsection
