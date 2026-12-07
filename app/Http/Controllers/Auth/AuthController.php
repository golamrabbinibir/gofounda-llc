<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Services\WalletService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function showRegister() { return view('auth.register'); }

    public function register(Request $r, WalletService $wallet)
    {
        $data = $r->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ]);

        $user = User::create($data); // role defaults to client
        $wallet->walletFor($user);
        app(\App\Services\ReferralService::class)->attach($user, $r->session()->pull('ref'));
        try {
            app(\App\Services\EmailService::class)->sendTemplate($user->email, 'welcome', ['name' => $user->name, 'site' => config('app.name')], '/dashboard');
        } catch (\Throwable $e) {
        }

        Auth::login($user);
        $r->session()->regenerate();
        $code = app(OtpService::class)->issue($user, 'verify');
        $r->session()->flash('dev_code', app(OtpService::class)->devHint($code));

        return redirect()->route('verification.notice');
    }

    /** Client: confirm email with the 6-digit code. */
    public function verifyCode(Request $r, OtpService $otp)
    {
        $r->validate(['code' => ['required', 'string', 'max:12']]);
        $user = $r->user();
        if ($user->hasVerifiedEmail()) {
            return redirect('/dashboard');
        }
        if (! $otp->verify($user, 'verify', $r->code)) {
            return back()->withErrors(['code' => 'That code is wrong or expired. Check the email or request a new code.']);
        }
        $user->markEmailAsVerified();

        return redirect()->intended('/dashboard')->with('status', 'Email verified. Welcome aboard!');
    }

    public function resendVerifyCode(Request $r, OtpService $otp)
    {
        $user = $r->user();
        if ($user->hasVerifiedEmail()) {
            return redirect('/dashboard');
        }
        if (! $otp->canResend($user, 'verify')) {
            return back()->with('status', 'Please wait a few seconds before asking for another code.');
        }
        $code = $otp->issue($user, 'verify');

        return back()->with('status', 'A new code was sent to '.$user->email.'.')->with('dev_code', $otp->devHint($code));
    }

    public function showLogin() { return view('auth.login'); }

    private function landing(User $user)
    {
        if ($user->role === 'staff') {
            return redirect()->intended($user->adminHome());
        }
        if ($user->isAdmin()) {
            return redirect()->intended('/admin');
        }

        return redirect()->intended('/dashboard');
    }

    /** Step 1 of the sign-in page: does an account exist for this email? */
    public function checkEmail(Request $r)
    {
        $d = $r->validate(['email' => ['required', 'email:rfc', 'max:190']]);
        $email = strtolower($d['email']);
        if ($email === \App\Services\DemoService::EMAIL && \App\Services\DemoService::enabled()) {
            app(\App\Services\DemoService::class)->ensure();
        }

        return response()->json(['exists' => User::where('email', $email)->exists()]);
    }

    public function login(Request $r, OtpService $otp)
    {
        $cred = $r->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        if (strtolower($cred['email']) === \App\Services\DemoService::EMAIL && \App\Services\DemoService::enabled()) {
            app(\App\Services\DemoService::class)->ensure(); // builds the demo client on first use
        }

        $user = User::where('email', $cred['email'])->first();
        if (! $user || ! Hash::check($cred['password'], $user->password)) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }
        if ($user->status !== 'active') {
            return back()->withErrors(['email' => 'This account is suspended. Please contact support.'])->onlyInput('email');
        }

        // Admin and staff need an emailed code. Clients sign in with just email + password.
        if ($user->role !== 'client' && config('app.admin_otp')) {
            $r->session()->put('otp_pending', ['id' => $user->id, 'remember' => $r->boolean('remember')]);
            $code = $otp->issue($user, 'login');

            return redirect()->route('login.otp')->with('dev_code', $otp->devHint($code));
        }

        Auth::login($user, $r->boolean('remember'));
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return $this->landing($user);
    }

    private function pendingUser(Request $r): ?User
    {
        $p = $r->session()->get('otp_pending');

        return $p ? User::find($p['id']) : null;
    }

    public function showOtp(Request $r)
    {
        $user = $this->pendingUser($r);
        if (! $user) {
            return redirect()->route('login');
        }
        $r->session()->keep(['dev_code']);

        [$a, $b] = explode('@', $user->email, 2) + [1 => ''];
        $masked = substr($a, 0, 2).str_repeat('*', max(2, strlen($a) - 2)).'@'.$b;

        return view('auth.otp', ['masked' => $masked]);
    }

    public function verifyOtp(Request $r, OtpService $otp)
    {
        $r->validate(['code' => ['required', 'string', 'max:12']]);
        $user = $this->pendingUser($r);
        if (! $user) {
            return redirect()->route('login');
        }
        if (! $otp->verify($user, 'login', $r->code)) {
            return back()->withErrors(['code' => 'That code is wrong or expired. Check your email or request a new code.']);
        }
        $remember = (bool) ($r->session()->get('otp_pending')['remember'] ?? false);
        $r->session()->forget('otp_pending');

        Auth::login($user, $remember);
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return $this->landing($user);
    }

    public function resendOtp(Request $r, OtpService $otp)
    {
        $user = $this->pendingUser($r);
        if (! $user) {
            return redirect()->route('login');
        }
        if (! $otp->canResend($user, 'login')) {
            return back()->with('status', 'Please wait a few seconds before asking for another code.');
        }
        $code = $otp->issue($user, 'login');

        return back()->with('status', 'A new code was sent.')->with('dev_code', $otp->devHint($code));
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function showForgot() { return view('auth.forgot'); }

    public function sendReset(Request $r)
    {
        $r->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($r->only('email'));

        // Same response either way: do not reveal which emails exist.
        return back()->with('status', 'If that email exists, a reset link has been sent.');
    }

    public function showReset(Request $r, string $token) { return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]); }

    public function reset(Request $r)
    {
        $r->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password reset. You can sign in now.')
            : back()->withErrors(['email' => __($status)]);
    }
}
