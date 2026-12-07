<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** "Continue with Google" sign-up / sign-in (plain OAuth 2.0, no extra package needed). */
class GoogleController extends Controller
{
    public function redirect(Request $r)
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in is not set up yet. Please use your email and password.']);
        }
        $state = Str::random(40);
        $r->session()->put('google_state', $state);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('google.callback'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $r, WalletService $wallet)
    {
        $fail = fn (string $m) => redirect()->route('login')->withErrors(['email' => $m]);

        $expected = $r->session()->pull('google_state');
        if ($r->filled('error') || ! $r->filled('code') || ! $expected || ! hash_equals($expected, (string) $r->query('state'))) {
            return $fail('Google sign-in was cancelled or expired. Please try again.');
        }

        try {
            $tok = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $r->query('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => route('google.callback'),
                'grant_type' => 'authorization_code',
            ]);
            if (! $tok->ok()) {
                return $fail('Could not sign in with Google. Please try again.');
            }
            $p = Http::withToken($tok->json('access_token'))->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');
            if (! $p->ok() || ! $p->json('email') || ! $p->json('email_verified')) {
                return $fail('Your Google email could not be verified.');
            }
        } catch (\Throwable $e) {
            return $fail('Could not reach Google. Please try again.');
        }

        $gid = (string) $p->json('sub');
        $email = strtolower((string) $p->json('email'));
        $user = User::where('google_id', $gid)->first() ?? User::where('email', $email)->first();
        $isNew = false;

        if ($user) {
            if ($user->role !== 'client') {
                return $fail('Team accounts must sign in with email and password.');
            }
            if ($user->status !== 'active') {
                return $fail('This account is suspended. Please contact support.');
            }
            $user->forceFill(['google_id' => $user->google_id ?: $gid, 'email_verified_at' => $user->email_verified_at ?: now()])->save();
        } else {
            $isNew = true;
            $user = new User(['name' => (string) ($p->json('name') ?: Str::before($email, '@')), 'email' => $email, 'password' => Hash::make(Str::random(40))]);
            $user->google_id = $gid;
            $user->email_verified_at = now();
            $user->save();
            $wallet->walletFor($user);
            app(\App\Services\ReferralService::class)->attach($user, $r->session()->pull('ref'));
            try {
                app(\App\Services\EmailService::class)->sendTemplate($user->email, 'welcome', ['name' => $user->name, 'site' => config('app.name')], '/dashboard');
            } catch (\Throwable $e) {
            }
        }

        Auth::login($user, true);
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended('/dashboard')->with('status', $isNew ? 'Welcome to '.config('app.name').'!' : null);
    }
}
