@extends('layouts.app')
@section('title', 'Create account — '.config('app.name'))
@section('content')
<div class="min-h-[70vh] grid place-items-center px-4 py-12 bg-gradient-to-b from-violet-50/70 to-white">
<div class="w-full max-w-md card p-8" x-data="{ show:false }">
<h1 class="text-2xl font-extrabold text-center">Create your account</h1>
<p class="text-sm text-slate-500 mt-1 mb-6 text-center">Start your US company in minutes.</p>
@include('auth._google-button', ['label' => 'Sign up with Google'])
<form method="POST" action="{{ route('register') }}" class="space-y-4">@csrf
<div><label class="label">Full name</label><input name="name" value="{{ old('name') }}" required autocomplete="name" class="input" placeholder="Your full name"></div>
<div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', request('email')) }}" required autocomplete="email" class="input" placeholder="you@example.com"></div>
<div><label class="label">Phone / WhatsApp</label><input name="phone" value="{{ old('phone') }}" required autocomplete="tel" class="input" placeholder="+1 (555) 123-4567"></div>
<div><label class="label">Password</label>
<div class="relative"><input :type="show ? 'text' : 'password'" name="password" required autocomplete="new-password" class="input pr-16" placeholder="At least 8 characters"><button type="button" @click="show=!show" class="absolute inset-y-0 right-3 text-xs font-semibold text-brand-700" x-text="show ? 'Hide' : 'Show'"></button></div>
<p class="text-xs text-slate-500 mt-1">Use letters and numbers.</p></div>
<input type="hidden" name="password_confirmation" x-ref="pc">
<label class="flex items-start gap-2 text-sm"><input type="checkbox" name="terms" value="1" required class="mt-1 rounded text-brand-600"> <span>I agree to the <a href="{{ route('terms') }}" class="text-brand-600">Terms</a> and <a href="{{ route('privacy') }}" class="text-brand-600">Privacy Policy</a>.</span></label>
<button class="btn-primary w-full justify-center py-3" @click="$refs.pc.value=$root.querySelector('[name=password]').value">Create account</button></form>
<p class="mt-6 text-sm text-center text-slate-500">Already have an account? <a href="{{ route('login') }}" class="text-brand-600 font-semibold">Sign in</a></p>
</div></div>
@endsection
