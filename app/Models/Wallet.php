<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Wallet extends Model
{
    protected $fillable = ['user_id'];

    protected function casts(): array { return ['balance' => 'decimal:2']; }

    public function user() { return $this->belongsTo(User::class); }
    public function transactions() { return $this->hasMany(WalletTransaction::class)->latest('id'); }
}
