@extends('layouts.app')
@section('content')
<div class="min-h-[70vh] grid place-items-center px-4 py-12"><div class="w-full max-w-md card p-8">
<h1 class="text-2xl font-extrabold">Set a new password</h1>
<form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $email) }}" required class="input"></div>
<div><label class="label">New password</label><input type="password" name="password" required class="input"></div>
<div><label class="label">Confirm password</label><input type="password" name="password_confirmation" required class="input"></div>
<button class="btn-primary w-full justify-center py-3">Reset password</button></form>
</div></div>
@endsection
