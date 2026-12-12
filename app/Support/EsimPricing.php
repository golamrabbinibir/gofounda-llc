<?php

namespace App\Support;

/** Extra lines on an eSIM order: one-time number fee (new numbers only) and estimated state tax. */
class EsimPricing
{
    /** @return array<int, array{title:string, price:float}> */
    public static function surcharges(?string $state, float $planPrice, bool $newNumber): array
    {
        $lines = [];
        $fee = $newNumber ? (float) config('esim.number_fee', 0) : 0.0;
        if ($fee > 0) {
            $lines[] = ['title' => 'One-time number fee', 'price' => round($fee, 2)];
        }
        $rate = (float) (config('esim.tax')[$state] ?? 0);
        if ($rate > 0) {
            $lines[] = ['title' => 'Estimated tax ('.$state.' '.rtrim(rtrim(number_format($rate, 2), '0'), '.').'%)', 'price' => round(($planPrice + $fee) * $rate / 100, 2)];
        }

        return $lines;
    }
}
