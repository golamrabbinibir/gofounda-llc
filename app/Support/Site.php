<?php

namespace App\Support;

/**
 * One codebase, up to two storefronts.
 *   SITE_MODE=all  -> everything (default)
 *   SITE_MODE=ads  -> Facebook / TikTok / USA IP / digital products (no LLC, no business bank, no US address)
 *   SITE_MODE=llc  -> USA LLC formation + Business Bank + US address & related US business services only
 */
class Site
{
    /** Categories that belong to the LLC & Bank storefront. */
    public const LLC_CATEGORIES = ['llc-formation', 'us-banking-services', 'us-business-setup', 'us-address-services', 'itin-tax-services', 'stripe-payment-setup', 'shop-esim', 'shop-web'];

    public static function mode(): string
    {
        $m = (string) config('app.site_mode', 'all');

        return in_array($m, ['ads', 'llc'], true) ? $m : 'all';
    }

    public static function isAds(): bool { return self::mode() === 'ads'; }

    public static function isLlc(): bool { return self::mode() === 'llc'; }

    /** LLC / Bank / US-address features and pages are available. */
    public static function hasLlc(): bool { return self::mode() !== 'ads'; }

    /** Ads / digital catalog is available. */
    public static function hasAds(): bool { return self::mode() !== 'llc'; }

    /** Hide the other storefront's data in web requests (console / seeders always see everything). */
    public static function scoped(): bool
    {
        return self::mode() !== 'all' && ! app()->runningInConsole();
    }

    public static function tagline(): string
    {
        return match (self::mode()) {
            'ads' => 'Ad accounts, Business Managers, TikTok, Facebook, USA IP and more, all from one wallet.',
            'llc' => 'USA LLC formation, EIN, business bank account and US address, all from one wallet.',
            default => 'Ad accounts, US LLC, bank account and more, all from one wallet.',
        };
    }
}
