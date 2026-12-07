@extends('layouts.app')
@section('title', 'Log in or create account — '.config('app.name'))
@section('content')
@php
    $isAdmin = request()->boolean('admin') || str_contains((string) session('url.intended', ''), '/admin');
@endphp
{{-- Same purple-to-crimson look as the rest of the website --}}
<section class="relative overflow-hidden text-white" style="background:linear-gradient(to bottom,rgba(248,250,252,0) 0%,rgba(248,250,252,0) 60%,rgba(248,250,252,.35) 78%,rgba(248,250,252,.8) 92%,#f8fafc 100%),radial-gradient(46rem 24rem at 88% 2%,rgba(255,196,206,.42),transparent 66%),radial-gradient(40rem 24rem at 6% 58%,rgba(196,128,255,.30),transparent 66%),linear-gradient(90deg,#6d2689 0%,#9b3dbd 50%,#e63e66 100%)">
    <div class="relative max-w-md mx-auto px-4 sm:px-6 pt-12 pb-20 sm:pt-16 sm:pb-28 text-center">
        @if($isAdmin)<span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-bold tracking-widest backdrop-blur">ADMIN</span>@endif
        <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $isAdmin ? 'Welcome back' : 'Welcome to '.config('app.name') }}</h1>
        <p class="mt-2 text-sm sm:text-base text-white/80">{{ $isAdmin ? 'For the team: use your email and password.' : 'Enter your email to log in or create your account.' }}</p>
    </div>
</section>

<div class="relative -mt-16 sm:-mt-20 pb-16 px-4">
    <div class="w-full max-w-md mx-auto card p-7 sm:p-8 shadow-xl shadow-brand-900/10">
        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ $isAdmin ? 'Sign in' : 'Log in or create account' }}</h2>

        @if($errors->any())
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif
        @if(session('status'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
        @endif

        @if($isAdmin)
        <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-5" x-data="{show:false}">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Password</label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" name="password" required autocomplete="current-password" class="input pr-16">
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-4 text-sm font-semibold text-slate-500 hover:text-slate-800" x-text="show ? 'Hide' : 'Show'">Show</button>
                </div>
            </div>
            <label class="flex items-center gap-2.5 text-sm text-slate-700 select-none">
                <input type="checkbox" name="remember" value="1" checked class="h-4 w-4 rounded border-slate-300" style="accent-color:#9b3dbd">
                <span>Keep me signed in for <b>24 hours</b></span>
            </label>
            <button class="btn-primary w-full justify-center py-3 text-base">Sign in</button>
        </form>
        <p class="mt-6 text-sm"><a href="{{ route('password.request') }}" class="font-semibold text-brand-700 hover:underline underline-offset-2">Forgot password?</a></p>
        @else
        {{-- Step 1: email. Step 2: password (account exists) or a "create account" offer (no account). --}}
        <div class="mt-5" x-data="{
            step: '{{ old('name') !== null ? 'new' : (old('email') && $errors->any() ? 'password' : 'email') }}', email: @js(old('email', '')), show: false, busy: false, err: '',
            async next(){
                this.err=''; if(!this.email || !this.$refs.em.checkValidity()){ this.$refs.em.reportValidity(); return; }
                this.busy = true;
                try{
                    const r = await fetch(@js(route('login.check')), {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@js(csrf_token())}, body: JSON.stringify({email:this.email})});
                    const j = await r.json();
                    if(!r.ok){ this.err = 'Please enter a valid email address.'; }
                    else { this.step = j.exists ? 'password' : 'new'; if(j.exists){ this.$nextTick(()=>this.$refs.pw.focus()) } }
                }catch(e){ this.err='Could not check your email. Please try again.'; }
                this.busy = false;
            }
        }">
            <div x-show="step === 'email'">
                @include('auth._google-button', ['label' => 'Continue with Google'])
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-5" @submit.prevent="step === 'password' ? $el.submit() : (step === 'email' ? next() : null)">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-1.5">Email</label>
                    <div class="relative">
                        <input x-ref="em" type="email" name="email" x-model="email" :readonly="step !== 'email'" required autofocus autocomplete="email" placeholder="you@example.com" class="input" :class="step !== 'email' && 'bg-slate-50 pr-20'">
                        <button type="button" x-show="step !== 'email'" x-cloak @click="step='email'" class="absolute inset-y-0 right-0 px-4 text-sm font-semibold text-brand-700">Change</button>
                    </div>
                    <p x-show="err" x-cloak class="mt-1.5 text-xs text-rose-600" x-text="err"></p>
                </div>

                <div x-show="step === 'email'">
                    <button type="button" @click="next()" :disabled="busy" class="btn-primary w-full justify-center py-3 text-base disabled:opacity-60"><span x-text="busy ? 'Checking…' : 'Continue'"></span></button>
                </div>

                <div x-show="step === 'password'" x-cloak class="space-y-5">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Password</label>
                        <div class="relative">
                            <input x-ref="pw" :type="show ? 'text' : 'password'" name="password" :disabled="step !== 'password'" :required="step === 'password'" autocomplete="current-password" class="input pr-16">
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-4 text-sm font-semibold text-slate-500 hover:text-slate-800" x-text="show ? 'Hide' : 'Show'">Show</button>
                        </div>
                    </div>
                    <label class="flex items-center gap-2.5 text-sm text-slate-700 select-none">
                        <input type="checkbox" name="remember" value="1" checked class="h-4 w-4 rounded border-slate-300" style="accent-color:#b8203f">
                        <span>Keep me signed in for <b>24 hours</b></span>
                    </label>
                    <button class="btn-primary w-full justify-center py-3 text-base">Sign in</button>
                    <p class="text-sm"><a href="{{ route('password.request') }}" class="font-semibold text-brand-700 hover:underline underline-offset-2">Forgot password?</a></p>
                </div>

            </form>

            {{-- No account yet: create it right here, no separate page --}}
            <form method="POST" action="{{ route('register') }}" x-show="step === 'new'" x-cloak class="space-y-4" x-data="{ pw: false }">
                @csrf
                <input type="hidden" name="email" :value="email">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><b>New here?</b> No account for this email yet. Fill in the details below to create one.</div>
                <div><label class="block text-sm font-semibold text-slate-800 mb-1.5">Full name</label><input name="name" value="{{ old('name') }}" :required="step === 'new'" :disabled="step !== 'new'" autocomplete="name" placeholder="Your full name" class="input"></div>
                <div><label class="block text-sm font-semibold text-slate-800 mb-1.5">Phone / WhatsApp</label><input name="phone" value="{{ old('phone') }}" :required="step === 'new'" :disabled="step !== 'new'" autocomplete="tel" placeholder="+1 (555) 123-4567" class="input"></div>
                <div><label class="block text-sm font-semibold text-slate-800 mb-1.5">Create a password</label>
                    <div class="relative"><input :type="pw ? 'text' : 'password'" name="password" :required="step === 'new'" :disabled="step !== 'new'" autocomplete="new-password" placeholder="At least 8 characters, letters and numbers" class="input pr-16" x-on:input="$refs.pc.value = $event.target.value"><button type="button" @click="pw = !pw" class="absolute inset-y-0 right-0 px-4 text-sm font-semibold text-slate-500 hover:text-slate-800" x-text="pw ? 'Hide' : 'Show'">Show</button></div>
                    <input type="hidden" name="password_confirmation" x-ref="pc">
                </div>
                <label class="flex items-start gap-2 text-sm text-slate-700"><input type="checkbox" name="terms" value="1" :required="step === 'new'" :disabled="step !== 'new'" class="mt-1 rounded"> <span>I agree to the <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-brand-700">Terms</a> and <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-brand-700">Privacy Policy</a>.</span></label>
                <button class="btn-primary w-full justify-center py-3 text-base">Create account</button>
                <button type="button" @click="step='email'" class="w-full text-center text-sm font-semibold text-slate-500 hover:text-slate-800">Use a different email</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
