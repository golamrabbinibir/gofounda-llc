<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The ONLY place wallet balances change.
 * Every operation: DB transaction + row lock + append-only ledger + idempotency.
 */
class WalletService
{
    public function walletFor(User $user): Wallet
    {
        $wallet = Wallet::firstOrCreate(['user_id' => $user->id]);
        if ($wallet->wasRecentlyCreated) {
            $wallet->refresh(); // pick up the DB default balance (0.00)
        }

        return $wallet;
    }

    public function credit(User $user, string|float $amount, string $type, ?string $refType = null, ?int $refId = null, ?string $idemKey = null, ?string $note = null, ?int $by = null): WalletTransaction
    {
        return $this->apply($user, $amount, 'credit', $type, $refType, $refId, $idemKey, $note, $by);
    }

    public function debit(User $user, string|float $amount, string $type, ?string $refType = null, ?int $refId = null, ?string $idemKey = null, ?string $note = null, ?int $by = null): WalletTransaction
    {
        return $this->apply($user, $amount, 'debit', $type, $refType, $refId, $idemKey, $note, $by);
    }

    private function apply(User $user, string|float $amount, string $direction, string $type, ?string $refType, ?int $refId, ?string $idemKey, ?string $note, ?int $by): WalletTransaction
    {
        $cents = Money::toCents($amount);
        if ($cents <= 0) {
            throw new \InvalidArgumentException('Amount must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $cents, $direction, $type, $refType, $refId, $idemKey, $note, $by) {
            // Idempotent replay: same key returns the original transaction, no second charge.
            if ($idemKey && ($existing = WalletTransaction::where('idempotency_key', $idemKey)->first())) {
                return $existing;
            }

            $this->walletFor($user);
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            $before = Money::toCents($wallet->balance);
            $after = $direction === 'credit' ? $before + $cents : $before - $cents;

            if ($after < 0) {
                throw new InsufficientBalanceException('Insufficient wallet balance.');
            }

            $wallet->balance = Money::fromCents($after);
            $wallet->save();

            return WalletTransaction::create([
                'txn_id' => 'TXN-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => $type,
                'direction' => $direction,
                'amount' => Money::fromCents($cents),
                'balance_before' => Money::fromCents($before),
                'balance_after' => Money::fromCents($after),
                'reference_type' => $refType,
                'reference_id' => $refId,
                'idempotency_key' => $idemKey,
                'note' => $note,
                'performed_by' => $by,
            ]);
        });
    }

    /** Integrity check: stored balance must equal ledger credits minus debits. */
    public function reconcile(): array
    {
        $bad = [];
        foreach (Wallet::all() as $w) {
            $credits = WalletTransaction::where('wallet_id', $w->id)->where('direction', 'credit')->sum('amount');
            $debits = WalletTransaction::where('wallet_id', $w->id)->where('direction', 'debit')->sum('amount');
            if (Money::toCents($w->balance) !== Money::toCents($credits) - Money::toCents($debits)) {
                $bad[] = $w->id;
            }
        }

        return $bad;
    }
}
