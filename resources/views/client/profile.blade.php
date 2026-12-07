@extends('layouts.client')
@section('title','Profile — '.config('app.name'))
@section('client')
<h1 class="text-2xl font-extrabold tracking-tight">Profile settings</h1>
<div class="mt-5 grid lg:grid-cols-2 gap-6">
<form method="POST" action="{{ route('profile.update') }}" class="card p-6 space-y-4">@csrf @method('PUT')
<div><label class="label">Full name</label><input name="name" value="{{ old('name',$user->name) }}" required class="input"></div>
<div><label class="label">Email</label><input value="{{ $user->email }}" disabled class="input bg-slate-50"></div>
<div class="grid sm:grid-cols-2 gap-3"><div><label class="label">Phone</label><input name="phone" value="{{ old('phone',$user->phone) }}" class="input"></div><div><label class="label">Country</label><input name="country" value="{{ old('country',$user->country) }}" class="input"></div></div>
<button class="btn-primary">Save changes</button></form>
<form method="POST" action="{{ route('profile.password') }}" class="card p-6 space-y-4">@csrf @method('PUT')
<h2 class="font-bold">Change password</h2>
<div><label class="label">Current password</label><input type="password" name="current_password" required class="input"></div>
<div><label class="label">New password</label><input type="password" name="password" required class="input"></div>
<div><label class="label">Confirm new password</label><input type="password" name="password_confirmation" required class="input"></div>
<button class="btn-primary">Update password</button></form></div>
@endsection
