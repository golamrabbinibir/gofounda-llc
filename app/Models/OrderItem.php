<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class OrderItem extends Model
{
    protected $guarded = [];

    protected function casts(): array { return ['addons' => 'array', 'price_snapshot' => 'decimal:2']; }

    /** True when this item has a state filing fee the customer has not paid yet. */
    public function stateFeeDue(): bool
    {
        return array_key_exists('state_fee_paid_at', $this->attributes) && (float) $this->state_fee > 0 && empty($this->state_fee_paid_at);
    }

    public function order() { return $this->belongsTo(Order::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
