@extends('layouts.app')
@section('content')
<div class="min-h-[70vh] grid place-items-center px-4 py-12"><div class="w-full max-w-md card p-8">
<h1 class="text-2xl font-extrabold">Verify your email</h1>
<p class="mt-2 text-sm text-slate-600">We sent a 6-digit code to <strong>{{ auth()->user()->email }}</strong>. Enter it below to open your account.</p>
@if(session('status'))<p class="mt-3 rounded-lg bg-emerald-50 p-2.5 text-sm text-emerald-700">{{ session('status') }}</p>@endif
@if(session('dev_code'))<p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800"><b>Local test mode:</b> email is not set up yet, so your code is <b class="font-mono text-base tracking-widest">{{ session('dev_code') }}</b>. This box never appears on a live site.</p>@endif
<form method="POST" action="{{ route('verification.code') }}" class="mt-6 space-y-4">@csrf
<div><label class="label">6-digit code</label><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus placeholder="000 000" class="input text-center font-mono text-2xl tracking-[.4em]"></div>
@error('code')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
<button class="btn-primary w-full justify-center py-3">Verify email</button></form>
<form method="POST" action="{{ route('verification.send') }}" class="mt-3">@csrf<button class="btn-ghost w-full justify-center">Send a new code</button></form>
<form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn-ghost w-full justify-center">Sign out</button></form>
</div></div>
@endsection
