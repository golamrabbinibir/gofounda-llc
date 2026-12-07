<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\User;
use App\Support\Money;

class CouponService
{
    /**
     * Validate a code for this user and basket. Returns [Coupon, discountCents].
     * Pass $lock = true inside the checkout transaction so usage limits cannot be beaten by parallel requests.
     *
     * @throws \DomainException with a client-friendly message
     */
    public function check(string $code, User $user, int $baseCents, bool $lock = false, ?int $productId = null): array
    {
        $q = Coupon::whereRaw('LOWER(code) = ?', [strtolower(trim($code))]);
        if ($lock) {
            $q->lockForUpdate();
        }
        $c = $q->first();
        if (! $c) {
            throw new \DomainException('This coupon code is not valid.');
        }

        if ($productId !== null && $c->products()->exists() && ! $c->products()->whereKey($productId)->exists()) {
            throw new \DomainException('This coupon does not work for this product.');
        }

        match ($c->state()) {
            'off' => throw new \DomainException('This coupon is not active.'),
            'scheduled' => throw new \DomainException('This coupon is not available yet.'),
            'expired' => throw new \DomainException('This coupon has expired.'),
            'used_up' => throw new \DomainException('This coupon has been fully used.'),
            default => null,
        };

        if ($c->per_user_limit !== null && CouponRedemption::where('coupon_id', $c->id)->where('user_id', $user->id)->count() >= $c->per_user_limit) {
            throw new \DomainException('You have already used this coupon.');
        }
        if ($baseCents < Money::toCents($c->min_order)) {
            throw new \DomainException('This coupon needs an order of at least $'.number_format((float) $c->min_order, 2).'.');
        }

        $off = $c->type === 'percent' ? (int) round($baseCents * (float) $c->value / 100) : Money::toCents($c->value);
        if ($c->max_discount !== null) {
            $off = min($off, Money::toCents($c->max_discount));
        }
        $off = max(0, min($off, $baseCents - 1)); // never make an order completely free

        return [$c, $off];
    }
}
