<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Audit;
use App\Services\InsufficientBalanceException;
use App\Services\NotificationService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    public function index(Request $r)
    {
        $filter = in_array($r->filter, ['idle7', 'idle15', 'idle30', 'nodeposit', 'inactive'], true) ? $r->filter : 'all';
        $term = trim((string) $r->q);
        $approvedIds = \App\Models\Deposit::where('status', 'approved')->select('user_id');

        $query = User::with('wallet')->withCount('orders')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%')
                ->orWhere('phone', 'like', '%'.$term.'%')
                ->when(ctype_digit(ltrim($term, '#')), fn ($x) => $x->orWhere('id', (int) ltrim($term, '#')))))
            ->when(in_array($filter, ['idle7', 'idle15', 'idle30'], true), function ($q) use ($filter) {
                $days = (int) substr($filter, 4);
                $q->whereRaw('COALESCE(last_login_at, created_at) < ?', [now()->subDays($days)]);
            })
            ->when($filter === 'nodeposit', fn ($q) => $q->whereNotIn('id', $approvedIds))
            ->when($filter === 'inactive', fn ($q) => $q->where('status', '!=', 'active'));

        return view('admin.clients.index', [
            'users' => $query->latest('id')->paginate(20)->withQueryString(),
            'filter' => $filter,
            'stats' => [
                'total' => User::count(),
                'active' => User::where('status', 'active')->count(),
                'inactive' => User::where('status', '!=', 'active')->count(),
                'wallets' => (float) \App\Models\Wallet::sum('balance'),
                'orders' => Order::count(),
                'open_orders' => Order::whereIn('status', ['pending', 'payment_processing', 'processing', 'awaiting_documents', 'in_progress'])->count(),
                'nodeposit' => User::whereNotIn('id', \App\Models\Deposit::where('status', 'approved')->select('user_id'))->count(),
            ],
        ]);
    }

    public function show(User $user, WalletService $wallet)
    {
        return view('admin.clients.show', [
            'user' => $user,
            'balance' => $wallet->walletFor($user)->balance,
            'orders' => Order::where('user_id', $user->id)->latest()->take(15)->get(),
            'tx' => WalletTransaction::where('user_id', $user->id)->latest('id')->take(20)->get(),
            'payOptions' => collect(\App\Models\PaymentMethod::orderBy('sort_order')->pluck('name'))->merge(['Cash', 'Bank transfer', 'Other'])->unique()->values(),
        ]);
    }

    public function topup(Request $r, User $user)
    {
        $v = $r->validate(['topup' => ['required', 'in:default,on,off']]);
        $user->forceFill(['topup_enabled' => ['default' => null, 'on' => true, 'off' => false][$v['topup']]])->save();

        return back()->with('status', 'Self top-up for this client: '.strtoupper($v['topup']).'.');
    }

    public function adjust(Request $r, User $user, WalletService $wallet, NotificationService $n)
    {
        $d = $r->validate([
            'direction' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'reason' => 'required|max:190',
            'paid_via' => 'required_if:direction,credit|nullable|max:60',
            'payment_ref' => 'required_if:direction,credit|nullable|max:190',
        ], [
            'paid_via.required_if' => 'Select how the client paid.',
            'payment_ref.required_if' => 'Enter the transaction ID of the client payment.',
        ]);

        try {
            // Server-generated key: a double click of the same form submit is protected by the request token + ledger lock.
            $key = 'adj-'.$user->id.'-'.Str::uuid();
            if ($d['direction'] === 'credit') {
                $tx = $wallet->credit($user, $d['amount'], 'admin_credit', 'admin', $r->user()->id, $key, $d['reason'], $r->user()->id);
                $tx->update(['paid_via' => $d['paid_via'], 'payment_ref' => $d['payment_ref']]);
                $d['reason'] .= ' (Paid via '.$d['paid_via'].', transaction ID '.$d['payment_ref'].')';
            } else {
                $wallet->debit($user, $d['amount'], 'admin_debit', 'admin', $r->user()->id, $key, $d['reason'], $r->user()->id);
            }
        } catch (InsufficientBalanceException $e) {
            return back()->withErrors(['amount' => 'Client balance is lower than the amount to deduct.']);
        }

        Audit::log('wallet.adjust', 'user', $user->id, ['direction' => $d['direction'], 'amount' => $d['amount'], 'reason' => $d['reason'], 'paid_via' => $d['paid_via'] ?? null, 'payment_ref' => $d['payment_ref'] ?? null]);
        $n->notify($user, 'wallet', 'Wallet '.($d['direction'] === 'credit' ? 'credited' : 'debited').' '.Money::format($d['amount']), $d['reason'], '/wallet', template: $d['direction'] === 'credit' ? 'wallet_credit' : 'wallet_debit', vars: ['amount' => Money::format($d['amount']), 'reason' => $d['reason']]);

        return back()->with('status', 'Wallet adjusted.');
    }

    public function update(Request $r, User $user)
    {
        $d = $r->validate(['status' => 'required|in:active,suspended', 'role' => 'nullable|in:client,staff,admin']);
        abort_if($user->id === $r->user()->id, 403, 'You cannot change your own access.');
        abort_if($user->role === 'super_admin', 403);

        $user->status = $d['status'];
        if ($r->user()->role === 'super_admin' && ! empty($d['role'])) {
            $user->role = $d['role'];
        }
        $user->save();
        Audit::log('user.update', 'user', $user->id, ['status' => $user->status, 'role' => $user->role]);

        return back()->with('status', 'Account updated.');
    }
}
