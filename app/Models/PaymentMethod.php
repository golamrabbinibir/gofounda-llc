<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class PaymentMethod extends Model
{
    protected $fillable = ['name', 'instructions', 'is_active', 'fee_percent', 'sort_order', 'rate'];

    protected $hidden = ['config'];

    protected function casts(): array { return ['is_active' => 'boolean', 'config' => 'encrypted:array']; }

    // config is set explicitly (never via request mass assignment)
    public function setConfigValues(array $values): void { $this->config = $values; }

    public function cfg(string $key, mixed $default = null): mixed { return ($this->config ?? [])[$key] ?? $default; }

    public function deposits() { return $this->hasMany(Deposit::class, 'payment_method_id'); }

    public function isManual(): bool { return in_array($this->driver, ['bank', 'crypto', 'bdt'], true); }

    public function typeLabel(): string
    {
        return ['bank' => 'Bank Transfer', 'crypto' => 'Crypto', 'bdt' => 'Mobile Wallet (BDT)', 'stripe' => 'Card gateway', 'paypal' => 'PayPal gateway'][$this->driver] ?? ucfirst($this->driver);
    }

    /** Builds the text clients see from the structured fields saved in config. */
    public static function buildInstructions(string $driver, array $c): string
    {
        $lines = [];
        if ($driver === 'bank') {
            $lines[] = 'Bank: '.($c['bank_name'] ?? '');
            $lines[] = 'Account name: '.($c['holder'] ?? '');
            $lines[] = 'Account number: '.($c['account_number'] ?? '');
            foreach (['branch' => 'Branch', 'account_type' => 'Account type', 'routing' => 'Routing number'] as $k => $l) {
                if (! empty($c[$k])) {
                    $lines[] = $l.': '.$c[$k];
                }
            }
            $lines[] = 'Transfer the amount, then enter the transfer reference below and upload your payment proof.';
        } elseif ($driver === 'crypto') {
            $lines[] = ($c['provider'] ?? 'Crypto').': '.($c['address'] ?? '');
            if (! empty($c['network'])) {
                $lines[] = 'Network: '.$c['network'];
            }
            $lines[] = 'Send the amount, then paste the transaction hash (TXID) or order ID below.';
        } elseif ($driver === 'bdt') {
            $lines[] = ($c['provider'] ?? 'Mobile wallet').(! empty($c['wallet_type']) ? ' ('.$c['wallet_type'].')' : '').': '.($c['number'] ?? '');
            $lines[] = 'Use Send Money, then paste the transaction ID (TrxID) below.';
        }
        if (! empty($c['note'])) {
            $lines[] = $c['note'];
        }

        return implode("\n", $lines);
    }
}
