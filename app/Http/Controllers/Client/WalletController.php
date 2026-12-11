<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\WalletTransaction;
use App\Services\DepositService;
use App\Services\Gateways;
use App\Services\NotificationService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function index(Request $r, WalletService $wallet)
    {
        $u = $r->user();
        $tab = $r->query('type');
        $tx = WalletTransaction::where('user_id', $u->id)
            ->when(in_array($tab, ['deposit', 'purchase', 'refund'], true), fn ($q) => $tab === 'purchase' ? $q->whereIn('type', ['purchase', 'state_fee']) : $q->where('type', $tab))
            ->latest('id')->paginate(15)->withQueryString();

        return view('client.wallet', [
            'balance' => $wallet->walletFor($u)->balance,
            'tx' => $tx,
            'tab' => $tab,
            'methods' => PaymentMethod::where('is_active', true)->orderBy('sort_order')->get(),
            'deposits' => Deposit::where('user_id', $u->id)->with('method')->latest('id')->take(10)->get(),
        ]);
    }

    /** Step-by-step "Add funds" page (amount -> payment method -> send & confirm). */
    public function addFunds(Request $r, WalletService $wallet)
    {
        if (! config('app.self_topup')) {
            return redirect()->route('wallet')->with('status', 'Balance is added by our team. Contact support to add balance.');
        }
        $u = $r->user();
        $rank = ['crypto' => 0, 'bank' => 1, 'bdt' => 2, 'stripe' => 3, 'paypal' => 4];
        $methods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get()
            ->sortBy(fn ($m) => ($rank[$m->driver] ?? 9) * 100 + $m->sort_order)->values()
            ->map(fn ($m) => [
                'id' => $m->id, 'name' => $m->name, 'driver' => $m->driver, 'code' => $m->code,
                'address' => $m->cfg('address') ?: ($m->cfg('number') ?: $m->cfg('account_number')),
                'network' => $m->cfg('network'), 'provider' => $m->cfg('provider'),
                'rate' => $m->rate ? (float) $m->rate : null,
                'manual' => $m->isManual(),
                'instructions' => $m->instructions,
            ]);

        return view('client.add-funds', [
            'balance' => $wallet->walletFor($u)->balance,
            'methods' => $methods,
            'deposits' => Deposit::where('user_id', $u->id)->with('method')->latest('id')->take(8)->get(),
        ]);
    }

    public function deposit(Request $r, Gateways $gw, NotificationService $n)
    {
        abort_unless(config('app.self_topup'), 404);
        $d = $r->validate([
            'payment_method_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:1', 'max:50000'],
            'user_reference' => ['nullable', 'string', 'max:190'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $pm = PaymentMethod::where('is_active', true)->findOrFail($d['payment_method_id']);

        // BDT deposits: client types BDT, we credit USD at the rate the admin set.
        $currency = 'USD';
        $original = null;
        $rate = null;
        $usd = $d['amount'];
        if ($pm->driver === 'bdt') {
            if (! $pm->rate || $pm->rate <= 0) {
                return back()->withErrors(['amount' => 'The BDT rate is not set yet. Please contact support.'])->withInput();
            }
            $currency = 'BDT';
            $original = $d['amount'];
            $rate = $pm->rate;
            $usd = round($original / $rate, 2);
            if ($usd < 1) {
                return back()->withErrors(['amount' => 'The minimum deposit is $1 (about ৳'.number_format($rate, 0).').'])->withInput();
            }
        }

        $dep = Deposit::create([
            'deposit_no' => 'DEP-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $r->user()->id,
            'payment_method_id' => $pm->id,
            'amount' => Money::fromCents(Money::toCents($usd)),
            'currency' => $currency,
            'original_amount' => $original,
            'rate' => $rate,
            'user_reference' => $d['user_reference'] ?? null,
            'proof_file' => $r->hasFile('proof') ? $r->file('proof')->store('deposit-proofs') : null,
        ]);

        try {
            if ($pm->driver === 'stripe') {
                return redirect()->away($gw->stripeCheckout($pm, $dep));
            }
            if ($pm->driver === 'paypal') {
                return redirect()->away($gw->paypalCreate($pm, $dep));
            }
        } catch (\Throwable $e) {
            $dep->update(['status' => 'failed', 'admin_note' => substr($e->getMessage(), 0, 190)]);

            return back()->withErrors(['amount' => 'Could not start the payment: '.$e->getMessage()]);
        }

        // Manual methods (bank, crypto, BDT): wait for admin verification.
        $n->notifyAdmins('deposit', 'New deposit request '.$dep->deposit_no, ($original ? '৳'.number_format($original, 0).' = ' : '').Money::format($dep->amount).' by '.$r->user()->name, '/admin/deposits');

        return redirect()->route('wallet.add')->with('status', 'Payment submitted. We are checking it now, and your balance updates as soon as it is confirmed.');
    }

    public function paypalReturn(Request $r, Gateways $gw)
    {
        $orderId = (string) $r->query('token');
        $pm = PaymentMethod::where('driver', 'paypal')->first();
        $dep = Deposit::where('gateway_ref', $orderId)->where('user_id', $r->user()->id)->first();
        abort_unless($pm && $dep, 404);

        try {
            $dep = $gw->paypalCapture($pm, $orderId);
        } catch (\Throwable $e) {
            return redirect()->route('wallet')->withErrors(['amount' => 'Payment could not be confirmed yet. If you were charged, contact support.']);
        }

        return redirect()->route('wallet')->with('status', $dep && $dep->status === 'approved' ? 'Payment confirmed. Wallet credited.' : 'Payment is being verified.');
    }

    public function proof(Request $r, Deposit $deposit)
    {
        abort_unless($deposit->user_id === $r->user()->id && $deposit->proof_file, 404);

        return response()->file(\Storage::path($deposit->proof_file));
    }
}
