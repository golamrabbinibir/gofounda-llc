<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * IP / proxy packages (with duration plans) and USA eSIM packages.
 * Idempotent (matched by slug). PRICES ARE PLACEHOLDERS: change them in Admin -> Products.
 * They start as "Pre-order": upload IP / eSIM stock, then approve each order (or switch the product to Ready stock).
 */
class NetworkProductsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $ip = Category::firstOrCreate(['slug' => 'ip-proxy'], ['name' => 'IP & Proxy', 'icon' => '🌐', 'sort_order' => 23, 'is_active' => true, 'show_on_home' => false]);
        $sim = Category::firstOrCreate(['slug' => 'esim-sim'], ['name' => 'eSIM & SIM', 'icon' => '📶', 'sort_order' => 24, 'is_active' => true, 'show_on_home' => false]);

        // [category, type, title, short, features, description, featured, plans[label, days, price]]
        $list = [
            [$ip, 'ip', 'USA Static Residential IP', 'Clean US residential IP, dedicated to you. Pick 1 day, 7 days or 1 month.',
                ['Dedicated to one user', 'HTTP / SOCKS5 supported', 'USA location', 'Credentials on your order page'],
                "A static residential IP from the USA for ad accounts, marketplaces and account safety.\n\nChoose how long you need it. Your IP details (host, port, username, password) appear on your order page right after delivery, with a validity date.",
                true, [['1 Day', 1, 3], ['7 Days', 7, 12], ['1 Month', 30, 35]]],
            [$ip, 'ip', 'USA Dedicated Datacenter IP', 'Fast dedicated datacenter IP from the USA.',
                ['Dedicated IP', 'High speed', 'HTTP / SOCKS5', 'Credentials on your order page'],
                "A fast dedicated USA datacenter IP. Best for general browsing, tools and automation.\n\nChoose your duration; the price shows instantly.",
                false, [['1 Day', 1, 1.5], ['7 Days', 7, 6], ['1 Month', 30, 18]]],
            [$ip, 'ip', 'UK Static Residential IP', 'Static residential IP from the United Kingdom.',
                ['Dedicated to one user', 'HTTP / SOCKS5 supported', 'UK location', 'Credentials on your order page'],
                "A static residential IP from the UK. Pick the duration that fits your work.",
                false, [['1 Day', 1, 3.5], ['7 Days', 7, 13], ['1 Month', 30, 38]]],

            [$sim, 'esim', 'USA eSIM - Data Package', 'US data eSIM. Scan the QR code or enter the code manually.',
                ['Delivered as QR code + manual activation code', 'Works on eSIM-compatible phones', 'USA data', 'Instant details on your order page'],
                "A USA data eSIM. After your order is delivered you get a QR code and the manual activation details (SM-DP+ address and activation code) on your order page.\n\nYour phone must support eSIM and be network-unlocked.",
                true, [['3 GB / 7 Days', 7, 9], ['10 GB / 15 Days', 15, 19], ['20 GB / 30 Days', 30, 29]]],
            [$sim, 'esim', 'USA eSIM - Unlimited Data', 'Unlimited US data eSIM for 7 or 30 days.',
                ['Delivered as QR code + manual activation code', 'Unlimited data (fair use)', 'USA coverage', 'Instant details on your order page'],
                "A USA unlimited data eSIM. You receive a QR code and manual activation details on your order page.\n\nYour phone must support eSIM and be network-unlocked.",
                false, [['7 Days', 7, 19], ['30 Days', 30, 39]]],
            [$sim, 'esim', 'USA eSIM - Calls, SMS & Data', 'US number with calls, SMS and data on an eSIM.',
                ['US phone number', 'Calls, SMS and data', 'QR code + manual activation code', 'Instant details on your order page'],
                "A USA eSIM with a US number for calls, SMS and data. You receive the QR code and manual activation details on your order page.\n\nYour phone must support eSIM and be network-unlocked.",
                false, [['30 Days', 30, 35], ['90 Days', 90, 89]]],
        ];

        foreach ($list as [$cat, $type, $title, $short, $features, $desc, $featured, $plans]) {
            $p = Product::firstOrCreate(['slug' => Str::slug($title)], [
                'category_id' => $cat->id, 'type' => $type, 'title' => $title, 'short_description' => $short, 'description' => $desc,
                'price' => collect($plans)->min(fn ($pl) => $pl[2]), 'features' => $features,
                'delivery_info' => $type === 'esim' ? 'QR code + manual activation code on your order page' : 'IP details on your order page after delivery',
                'auto_deliver' => true, 'allow_preorder' => true, 'collect_info' => false,
                'is_featured' => $featured, 'is_active' => true, 'created_by' => $admin?->id,
            ]);
            if (! $p->wasRecentlyCreated) {
                continue;
            }
            foreach ($plans as $i => [$label, $days, $price]) {
                $p->plans()->create(['label' => $label, 'days' => $days, 'price' => $price, 'sort' => $i]);
            }
        }
    }
}
