<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A custom invoice an admin sends to one client. The client pays it from the wallet and gets an order. */
class Invoice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['total' => 'decimal:2', 'due_at' => 'date', 'paid_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function order() { return $this->belongsTo(Order::class); }
}
