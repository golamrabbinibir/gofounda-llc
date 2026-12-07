<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class DepositService
{
    public function __construct(private WalletService $wallet, private NotificationService $notes)
    {
    }

    /**
     * Approve a pending deposit and credit the wallet. Safe to call repeatedly
     * (webhook retries, double clicks): only the first call credits.
     */
    public function approve(Deposit $deposit, ?User $by = null, ?string $note = null): Deposit
    {
        $credited = DB::transaction(function () use ($deposit, $by, $note) {
            $locked = Deposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return false;
            }

            $this->wallet->credit($locked->user, $locked->amount, 'deposit', 'deposit', $locked->id, 'deposit-'.$locked->id, 'Deposit '.$locked->deposit_no, $by?->id);

            $locked->update(['status' => 'approved', 'reviewed_by' => $by?->id, 'reviewed_at' => now(), 'admin_note' => $note]);

            return true;
        });

        $deposit->refresh();
        if ($credited && ! empty($deposit->meta['order'])) {
            app(CheckoutService::class)->finalizeDeposit($deposit);
        }
        if ($credited && empty($deposit->meta['order'])) {
            $this->notes->notify($deposit->user, 'deposit', 'Deposit of '.Money::format($deposit->amount).' confirmed', 'Your wallet has been credited.', '/wallet', template: 'deposit_approved', vars: ['amount' => Money::format($deposit->amount), 'deposit_no' => $deposit->deposit_no]);
        }

        return $deposit;
    }

    public function reject(Deposit $deposit, User $by, ?string $note = null): Deposit
    {
        $changed = DB::transaction(function () use ($deposit, $by, $note) {
            $locked = Deposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return false;
            }
            $locked->update(['status' => 'rejected', 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'admin_note' => $note]);

            return true;
        });

        $deposit->refresh();
        if ($changed) {
            $this->notes->notify($deposit->user, 'deposit', 'Deposit '.$deposit->deposit_no.' was rejected', $note, '/wallet', template: 'deposit_rejected', vars: ['deposit_no' => $deposit->deposit_no, 'note' => (string) $note]);
        }

        return $deposit;
    }
}
