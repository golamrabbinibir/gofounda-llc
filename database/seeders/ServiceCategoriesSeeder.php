<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Puts each kind of service in its own category.
 * Idempotent and polite: a product is only moved while it still sits in its original category,
 * so anything you move by hand in Admin -> Products stays where you put it.
 */
class ServiceCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        // Service categories are reached through the Categories page, not the home page.
        // Only touched while the category was never edited, so your own toggles in Admin stay.
        Category::whereIn('slug', ['llc-formation', 'us-banking-services', 'us-business-setup', 'ip-proxy', 'esim-sim', 'business-manager-verification', 'account-recovery-appeals', 'stripe-payment-setup', 'itin-tax-services', 'us-address-services'])
            ->whereColumn('updated_at', 'created_at')->update(['show_on_home' => false]);

        $get = fn (string $slug) => Category::where('slug', $slug)->first();
        $new = fn (string $slug, string $name, string $icon, int $sort) => Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'icon' => $icon, 'sort_order' => $sort, 'is_active' => true, 'show_on_home' => false]);

        $new('itin-tax-services', 'Tax Services', '🧾', 28);
        Category::where('slug', 'itin-tax-services')->where('name', 'ITIN & Tax Services')->update(['name' => 'Tax Services', 'icon' => '🧾']);

        $meta = $get('facebook-meta-services');
        $setup = $get('us-business-setup');

        // [new category, [title LIKE patterns], [categories the product may currently be in]]
        $moves = [
            [$new('business-manager-verification', 'Business Manager Verification', '✅', 25), ['Business Manager Verification%'], [$meta]],
            [$new('account-recovery-appeals', 'Account Recovery & Appeals', '🔓', 26), ['Facebook Ad Account Suspension Recovery%', 'Facebook ID (Profile) Recovery%', 'Business Manager Restriction Appeal%'], [$meta]],
            [$new('stripe-payment-setup', 'Stripe & Payment Setup', '💳', 27), ['Stripe Account Opening%'], [$setup]],
            [$get('llc-formation'), ['ITIN Application%'], [$setup, $get('itin-tax-services')]],
            [$new('us-address-services', 'US Address Services', '📍', 29), ['USA Physical Resident Address%'], [$setup]],
        ];

        foreach ($moves as [$cat, $patterns, $from]) {
            $fromIds = collect($from)->filter()->pluck('id')->all();
            if (! $cat || ! $fromIds) {
                continue;
            }
            foreach ($patterns as $pattern) {
                Product::where('title', 'like', $pattern)->whereIn('category_id', $fromIds)->update(['category_id' => $cat->id]);
            }
        }

        // Categories created earlier (before the Home page switch existed) are hidden from home too, unless you changed them.
        Category::whereIn('slug', ['ip-proxy', 'esim-sim'])->whereColumn('updated_at', 'created_at')->update(['show_on_home' => false]);
    }
}
