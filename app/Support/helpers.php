<?php

if (! function_exists('money')) {
    function money(string|int|float|null $amount): string
    {
        return \App\Support\Money::format($amount);
    }
}
