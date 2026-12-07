<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class WalletTransaction extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'balance_before' => 'decimal:2', 'balance_after' => 'decimal:2', 'created_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }

    // Ledger is append-only.
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Wallet ledger is append-only.'));
        static::deleting(fn () => throw new \LogicException('Wallet ledger is append-only.'));
    }
}
