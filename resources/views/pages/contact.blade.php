@extends('layouts.app')
@section('title','Contact Us — '.config('app.name'))
@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-14"><h1 class="text-3xl font-extrabold tracking-tight">Contact us</h1><p class="mt-2 text-slate-500">Questions before you buy? Send us a message or use the live chat button.</p>
<form method="POST" action="{{ route('contact.send') }}" class="mt-8 card p-6 space-y-4">@csrf
<div class="grid sm:grid-cols-2 gap-4"><div><label class="label">Name</label><input name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required class="input"></div><div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required class="input"></div></div>
<div><label class="label">Subject</label><input name="subject" value="{{ old('subject') }}" class="input"></div>
<div><label class="label">Message</label><textarea name="message" rows="5" required class="input">{{ old('message') }}</textarea></div>
<button class="btn-primary">Send message</button></form></div>
@endsection
