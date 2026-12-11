<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** Shop: US eSIM numbers (3 types x 1 month / 6 months / 1 year, all renewable) and the professional website service. Prices are starting prices; edit them in Admin > Products. */
return new class extends Migration
{
    public function up(): void
    {
        $sim = Category::firstOrCreate(['slug' => 'shop-esim'], ['name' => 'US Mobile Number (eSIM)', 'icon' => '📶', 'sort_order' => 40, 'is_active' => true, 'show_on_home' => false]);
        $web = Category::firstOrCreate(['slug' => 'shop-web'], ['name' => 'Website Services', 'icon' => '🌐', 'sort_order' => 41, 'is_active' => true, 'show_on_home' => false]);

        $esims = [
            ['US eSIM Number - Unlimited Text', 'us-esim-unlimited-text', 'Unlimited text on a US number. Send and receive on all panels, use it anywhere in the world.',
                ['Unlimited text: send and receive on all panels', 'Works internationally', 'Real US number from the state and ZIP code you choose', 'Renew any time'], [['1 Month', 30, 9.99], ['6 Months', 180, 49.99], ['1 Year', 365, 89.99]]],
            ['US eSIM Number - 300 Minutes', 'us-esim-300-minutes', 'US number with 300 calling minutes. Use it anywhere in the world.',
                ['300 calling minutes', 'Works internationally', 'Real US number from the state and ZIP code you choose', 'Renew any time'], [['1 Month', 30, 14.99], ['6 Months', 180, 79.99], ['1 Year', 365, 149.99]]],
            ['US eSIM Number - Unlimited Minutes', 'us-esim-unlimited-minutes', 'Unlimited minutes to call 60+ countries, and free text.',
                ['Unlimited minutes: call 60+ countries', 'Free text', 'Works internationally', 'Real US number from the state and ZIP code you choose', 'Renew any time'], [['1 Month', 30, 29.99], ['6 Months', 180, 159.99], ['1 Year', 365, 299.99]]],
        ];
        foreach ($esims as $i => [$title, $slug, $short, $features, $plans]) {
            $p = Product::firstOrCreate(['slug' => $slug], [
                'category_id' => $sim->id, 'type' => 'service', 'title' => $title, 'short_description' => $short, 'description' => $short,
                'price' => $plans[0][2], 'features' => $features, 'delivery_info' => 'eSIM details on your order page after we approve it',
                'processing_time' => 'Usually within 24 hours', 'is_featured' => $i === 0, 'is_active' => true,
            ]);
            foreach ($plans as $k => [$label, $days, $price]) {
                if (! $p->plans()->where('label', $label)->exists()) {
                    $p->plans()->create(['label' => $label, 'days' => $days, 'price' => $price, 'sort' => $k]);
                }
            }
        }

        Product::firstOrCreate(['slug' => 'professional-business-website'], [
            'category_id' => $web->id, 'type' => 'service', 'title' => 'Professional Business Website',
            'short_description' => 'A modern, professional website for your business, designed and built by our team.',
            'description' => "We design and build a professional website for your business: homepage, about, services, contact form, mobile friendly and ready to launch.\n\nAfter you order, tell us about your business and what you want on the site.",
            'price' => 299, 'features' => ['Custom design', 'Mobile friendly', 'Contact form', 'Domain and hosting help'], 'processing_time' => '5 to 10 days',
            'collect_info' => true, 'is_featured' => false, 'is_active' => true,
        ]);
    }

    public function down(): void
    {
        Product::whereIn('slug', ['us-esim-unlimited-text', 'us-esim-300-minutes', 'us-esim-unlimited-minutes', 'professional-business-website'])->each->delete();
        Category::whereIn('slug', ['shop-esim', 'shop-web'])->delete();
    }
};
