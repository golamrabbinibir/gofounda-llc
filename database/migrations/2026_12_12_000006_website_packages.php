<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** Business website build packages (3 tiers). Starting prices: edit them in Admin > Products. */
return new class extends Migration
{
    public function up(): void
    {
        $web = Category::firstOrCreate(['slug' => 'shop-web'], ['name' => 'Website Services', 'icon' => '🌐', 'sort_order' => 41, 'is_active' => true, 'show_on_home' => false]);
        $rows = [
            ['Starter Website', 'website-starter', 199, 'A clean, professional website to get your business online fast.', '5 to 7 days',
                ['Up to 5 pages', 'Mobile friendly design', 'Contact form', 'Basic SEO setup', 'Domain and hosting help', '1 round of changes']],
            ['Business Website', 'website-business', 399, 'A complete business website with custom design and growth tools.', '7 to 10 days',
                ['Up to 10 pages', 'Custom design', 'Blog / news section', 'Live chat or WhatsApp button', 'SEO setup and Google Analytics', 'Domain and hosting help', '2 rounds of changes']],
            ['Premium Website + Online Store', 'website-premium', 799, 'Everything in Business, plus an online store that takes payments.', '10 to 15 days',
                ['Up to 20 pages', 'Online store (up to 20 products)', 'Card payments (Stripe)', 'Advanced SEO and speed optimization', 'Domain and hosting help', '3 rounds of changes', '1 month free support']],
        ];
        foreach ($rows as $i => [$title, $slug, $price, $short, $time, $features]) {
            Product::firstOrCreate(['slug' => $slug], [
                'category_id' => $web->id, 'type' => 'service', 'title' => $title, 'short_description' => $short,
                'description' => $short."\n\nAfter you order, tell us about your business and what you want on the site. Our team builds it and sends it for your approval.",
                'price' => $price, 'features' => $features, 'processing_time' => $time, 'collect_info' => true, 'is_featured' => $i === 1, 'is_active' => true,
            ]);
        }
        // The single placeholder website product is replaced by the three packages.
        Product::where('slug', 'professional-business-website')->update(['is_active' => false]);
    }

    public function down(): void
    {
        Product::whereIn('slug', ['website-starter', 'website-business', 'website-premium'])->each->delete();
        Product::where('slug', 'professional-business-website')->update(['is_active' => true]);
    }
};
