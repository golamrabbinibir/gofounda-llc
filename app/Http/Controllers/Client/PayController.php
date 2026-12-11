<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\CheckoutService;
use App\Services\Gateways;
use App\Services\InsufficientBalanceException;
use App\Services\NotificationService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The payment page for every order: account balance, crypto or card. */
class PayController extends Controller
{
    public function show(Request $r, CheckoutService $co, WalletService $wallet)
    {
        $intent = session('pay_intent');
        if (! $intent) {
            return redirect()->route('home')->with('status', 'Your checkout session ended. Please choose your service again.');
        }
        try {
            $q = $co->quote($r->user(), $intent);
        } catch (\DomainException $e) {
            return redirect($intent['back'] ?? route('home'))->withErrors(['product' => $e->getMessage()]);
        }
        $methods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get();
        $balance = (float) $wallet->walletFor($r->user())->balance;

        return view('pay', [
            'intent' => $intent, 'q' => $q, 'product' => $q['product'], 'balance' => $balance,
            'enough' => Money::toCents($balance) >= $q['total'],
            'crypto' => $methods->where('driver', 'crypto')->values(),
            'card' => $methods->firstWhere('driver', 'stripe'),
        ]);
    }

    public function submit(Request $r, CheckoutService $co, WalletService $wallet, Gateways $gw, NotificationService $n)
    {
        $intent = session('pay_intent');
        abort_unless($intent, 404);
        $user = $r->user();
        $d = $r->validate(['method' => ['required', 'in:wallet,crypto,card']]);
        try {
            $q = $co->quote($user, $intent);
        } catch (\DomainException $e) {
            return back()->withErrors(['method' => $e->getMessage()]);
        }
        $total = Money::fromCents($q['total']);
        $label = $q['product']->title.(! empty($intent['label']) ? ' · '.$intent['label'] : '');

        if ($d['method'] === 'wallet') {
            if (Money::toCents($wallet->walletFor($user)->balance) < $q['total']) {
                return back()->withErrors(['method' => 'Your account balance is not enough. Ask our team to add balance, or pay by crypto or card.']);
            }
            try {
                $order = $co->place($user, $intent, 'pay-'.$intent['token'], 'wallet', null);
            } catch (InsufficientBalanceException $e) {
                return back()->withErrors(['method' => 'Your account balance is not enough. Ask our team to add balance, or pay by crypto or card.']);
            } catch (\DomainException $e) {
                return back()->withErrors(['method' => $e->getMessage()]);
            }
            session()->forget('pay_intent');

            return redirect()->route('orders.show', $order)->with('status', 'Payment received. Your order is confirmed.');
        }

        $meta = ['order' => $intent];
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
            $n->notifyAdmins('deposit', 'New order payment '.$dep->deposit_no, Money::format($total).' crypto from '.$user->name.' for '.$label, '/admin/deposits');
            session()->forget('pay_intent');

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
            session()->forget('pay_intent');

            return redirect()->route('orders.show', $order)->with('status', 'Payment received. Your order is confirmed.');
        }

        return redirect()->route('dashboard')->with('status', 'We are confirming your card payment. Your order will appear here in a moment.');
    }
}
