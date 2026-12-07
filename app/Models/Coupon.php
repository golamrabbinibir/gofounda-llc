<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'min_order' => 'decimal:2', 'max_discount' => 'decimal:2', 'starts_at' => 'datetime', 'expires_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function products() { return $this->belongsToMany(Product::class, 'coupon_product'); }

    public function redemptions() { return $this->hasMany(CouponRedemption::class); }

    public function label(): string
    {
        return $this->type === 'percent' ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'% off' : '$'.number_format((float) $this->value, 2).' off';
    }

    public function appliesTo(): string
    {
        $n = $this->products->count();

        return $n === 0 ? 'All products' : ($n === 1 ? $this->products->first()->title : $n.' products');
    }

    /** active | scheduled | expired | used_up | off */
    public function state(): string
    {
        if (! $this->is_active) {
            return 'off';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'scheduled';
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'expired';
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return 'used_up';
        }

        return 'active';
    }
}
