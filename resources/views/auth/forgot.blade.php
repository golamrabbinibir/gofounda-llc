@extends('layouts.app')
@section('content')
<div class="min-h-[70vh] grid place-items-center px-4 py-12"><div class="w-full max-w-md card p-8">
<h1 class="text-2xl font-extrabold">Forgot password</h1><p class="text-sm text-slate-500 mt-1">We'll email you a reset link.</p>
<form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">@csrf
<div><label class="label">Email</label><input type="email" name="email" required class="input"></div>
<button class="btn-primary w-full justify-center py-3">Send reset link</button></form>
<p class="mt-6 text-sm text-center"><a href="{{ route('login') }}" class="text-brand-600 font-semibold">Back to sign in</a></p>
</div></div>
@endsection
