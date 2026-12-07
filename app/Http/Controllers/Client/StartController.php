<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\Gateways;
use App\Services\LlcCheckout;
use App\Services\NotificationService;
use App\Services\OtpService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Step-by-step LLC order: 1 business details -> 2 account -> 3 payment. */
class StartController extends Controller
{
    private function pkg(Product $product): Product
    {
        abort_unless($product->is_active && $product->type === 'llc_package', 404);

        return $product;
    }

    private function intent(Product $product): ?array
    {
        return session('llc_start.'.$product->id);
    }

    public function show(Product $product)
    {
        $this->pkg($product);

        return view('llc.start', [
            'product' => $product,
            'states' => config('llc_states', []),
            'categories' => LlcCheckout::CATEGORIES,
            'intent' => $this->intent($product) ?? [],
        ]);
    }

    public function details(Request $r, Product $product)
    {
        $this->pkg($product);
        $d = $r->validate([
            'llc_name' => ['required', 'string', 'max:120'],
            'category' => ['required', \Illuminate\Validation\Rule::in(LlcCheckout::CATEGORIES)],
            'state' => ['required', \Illuminate\Validation\Rule::in(array_keys(config('llc_states', [])))],
        ]);
        session(['llc_start.'.$product->id => $d + ['product_id' => $product->id, 'slug' => $product->slug]]);

        if (Auth::check()) {
            session(['url.intended' => route('llc.pay', $product)]);

            return redirect()->route('llc.pay', $product);
        }

        return redirect()->route('llc.account', $product);
    }

    public function account(Request $r, Product $product)
    {
        $this->pkg($product);
        if (Auth::check()) {
            return redirect()->route('llc.pay', $product);
        }
        if (! $this->intent($product)) {
            return redirect()->route('llc.start', $product);
        }

        return view('llc.start-account', ['product' => $product, 'intent' => $this->intent($product), 'q' => app(LlcCheckout::class)->quote($product, $this->intent($product)['state'])]);
    }

    public function createAccount(Request $r, Product $product, WalletService $wallet)
    {
        $this->pkg($product);
        abort_unless($this->intent($product), 404);
        $data = $r->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', PasswordRule::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], ['email.unique' => 'This email already has an account. Please log in instead.']);

        $user = User::create($data);
        $wallet->walletFor($user);
        app(\App\Services\ReferralService::class)->attach($user, $r->session()->pull('ref'));
        try {
            app(\App\Services\EmailService::class)->sendTemplate($user->email, 'welcome', ['name' => $user->name, 'site' => config('app.name')], '/dashboard');
        } catch (\Throwable $e) {
        }

        $keep = $this->intent($product);
        Auth::login($user);
        $r->session()->regenerate();
        session(['llc_start.'.$product->id => $keep, 'url.intended' => route('llc.pay', $product)]);
        $code = app(OtpService::class)->issue($user, 'verify');
        $r->session()->flash('dev_code', app(OtpService::class)->devHint($code));

        return redirect()->route('verification.notice');
    }

    public function pay(Request $r, Product $product, WalletService $wallet)
    {
        $this->pkg($product);
        $intent = $this->intent($product);
        if (! $intent) {
            return redirect()->route('llc.start', $product);
        }
        $q = app(LlcCheckout::class)->quote($product, $intent['state']);
        $methods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get();
        $balance = (float) $wallet->walletFor($r->user())->balance;

        return view('llc.start-pay', [
            'product' => $product, 'intent' => $intent, 'q' => $q,
            'balance' => $balance, 'enough' => Money::toCents($balance) >= $q['total'],
            'crypto' => $methods->where('driver', 'crypto')->values(),
            'card' => $methods->firstWhere('driver', 'stripe'),
        ]);
    }

    public function submit(Request $r, Product $product, LlcCheckout $co, WalletService $wallet, Gateways $gw, NotificationService $n)
    {
        $this->pkg($product);
        $intent = $this->intent($product);
        if (! $intent) {
            return redirect()->route('llc.start', $product);
        }
        $user = $r->user();
        $q = $co->quote($product, $intent['state']);
        $total = Money::fromCents($q['total']);
        $d = $r->validate(['method' => ['required', 'in:wallet,crypto,card']]);

        if ($d['method'] === 'wallet') {
            if (Money::toCents($wallet->walletFor($user)->balance) < $q['total']) {
                return back()->withErrors(['method' => 'Your wallet balance is not enough. Add funds, or pay by crypto or card.']);
            }
            try {
                $order = $co->payFromWallet($user, $product, $intent, 'start-'.$product->id.'-'.Str::random(10));
            } catch (\Throwable $e) {
                return back()->withErrors(['method' => $e instanceof \DomainException ? $e->getMessage() : 'Could not place the order. Please try again.']);
            }
            session()->forget('llc_start.'.$product->id);

            return redirect()->route('orders.show', $order)->with('status', 'Payment received. Your order is confirmed. Please send us the remaining details below.');
        }

        $meta = ['llc' => $intent];
        if ($d['method'] === 'crypto') {
            $x = $r->validate([
                'payment_method_id' => ['required', 'integer'],
                'txid' => ['required', 'string', 'max:190'],
                'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ]);
            $pm = PaymentMethod::where('is_active', true)->where('driver', 'crypto')->findOrFail($x['payment_method_id']);
            $dep = Deposit::create([
                'deposit_no' => 'DEP-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id, 'payment_method_id' => $pm->id, 'amount' => $total, 'currency' => 'USD',
                'user_reference' => $x['txid'], 'meta' => $meta,
                'proof_file' => $r->hasFile('proof') ? $r->file('proof')->store('deposit-proofs') : null,
            ]);
            $n->notifyAdmins('deposit', 'New LLC order payment '.$dep->deposit_no, Money::format($total).' crypto from '.$user->name.' for '.$intent['llc_name'], '/admin/deposits');
            session()->forget('llc_start.'.$product->id);

            return redirect()->route('dashboard')->with('status', 'Payment submitted. Your order is pending while our team confirms the crypto payment. We will email you as soon as it is approved.');
        }

        $pm = PaymentMethod::where('is_active', true)->where('driver', 'stripe')->firstOrFail();
        $dep = Deposit::create([
            'deposit_no' => 'DEP-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $user->id, 'payment_method_id' => $pm->id, 'amount' => $total, 'currency' => 'USD', 'meta' => $meta,
        ]);
        try {
            return redirect()->away($gw->stripeCheckout($pm, $dep));
        } catch (\Throwable $e) {
            $dep->update(['status' => 'failed', 'admin_note' => substr($e->getMessage(), 0, 190)]);

            return back()->withErrors(['method' => 'Could not start the card payment. Please try another method or try again.']);
        }
    }

    /** Customer returns from Stripe: confirm with Stripe, then show the order. */
    public function done(Request $r, Gateways $gw)
    {
        $dep = Deposit::where('deposit_no', (string) $r->query('d'))->where('user_id', $r->user()->id)->firstOrFail();
        if ($dep->status === 'pending' && ($pm = $dep->method) && $pm->driver === 'stripe') {
            try {
                $gw->stripeVerify($pm, $dep);
            } catch (\Throwable $e) {
            }
            $dep->refresh();
        }
        $order = Order::where('user_id', $r->user()->id)->where('idempotency_key', 'dep-'.$dep->id)->first();
        if ($order) {
            session()->forget('llc_start.'.($dep->meta['llc']['product_id'] ?? 0));

            return redirect()->route('orders.show', $order)->with('status', 'Payment received. Your order is confirmed. Please send us the remaining details below.');
        }

        return redirect()->route('dashboard')->with('status', 'We are confirming your card payment. Your order will appear here in a moment.');
    }
}
