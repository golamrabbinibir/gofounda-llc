<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Business Manager packages (names/prices taken from payysite.com) and extra LLC services.
 * Idempotent: matched by slug. Edit prices/stock in Admin → Products.
 */
class PayysiteListingsSeeder extends Seeder
{
    // DEMO_TITLES hidden at the end of run()
    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $meta = Category::firstOrCreate(['slug' => 'facebook-meta-services'], ['name' => 'Facebook & Meta Services', 'icon' => '📘', 'sort_order' => 20, 'is_active' => true]);
        $llcCat = Category::firstOrCreate(['slug' => 'llc-formation'], ['name' => 'LLC Formation', 'icon' => '🏢', 'sort_order' => 6, 'is_active' => true]);

        $setup = Category::firstOrCreate(['slug' => 'us-business-setup'], ['name' => 'US Business Setup', 'icon' => '🇺🇸', 'sort_order' => 22, 'is_active' => true]);
        $tik = Category::firstOrCreate(['slug' => 'tiktok-agency-accounts'], ['name' => 'TikTok Agency Accounts', 'icon' => '🎵', 'sort_order' => 19, 'is_active' => true]);
        $bmFields = [['Business name', 'text', true], ['Contact email', 'email', true], ['WhatsApp / Telegram contact', 'text', true], ['Anything we should know?', 'textarea', false]];
        $llcFields = [['LLC name', 'text', true], ['State', 'text', true], ['Owner full legal name', 'text', true], ['Contact email', 'email', true], ['Anything we should know?', 'textarea', false]];
        $note = "\n\nSecurity note: never send us any account password in an order form or chat.";

        // [category, title, short, price, compare, stock, featured, features, description, fields]
        $list = [
            // ---- TikTok agency packages (prices/stock from payysite.com) ----
            [$tik, 'TikTok Agency Account – BD Super Strong Advance Package (Double Verified)', 'TikTok agency ad account package (BD).', 2990, 3990, 3, true,
                ['TikTok agency ad account', 'Dedicated 24/7 support'],
                'TikTok agency ad account package (BD). Edit this description in the admin panel to list exactly what is included.'.$note, $bmFields],
            [$tik, 'TikTok Agency Account – USA Super Strong Advance Package (Double Verified)', 'TikTok agency ad account package (USA).', 2990, 3990, 23, true,
                ['TikTok agency ad account', '3 ad accounts', 'Dedicated 24/7 support'],
                'TikTok agency ad account package (USA) with 3 ad accounts. Edit this description in the admin panel to list exactly what is included.'.$note, $bmFields],
            [$tik, 'TikTok Agency Account – Premium Package (Single Verified)', 'TikTok agency ad account – premium package.', 1990, 2990, 3, false,
                ['TikTok agency ad account', 'Dedicated 24/7 support'],
                'TikTok agency ad account – premium package. Edit this description in the admin panel to list exactly what is included.'.$note, $bmFields],
            [$tik, 'TikTok Agency Account – Ultra Power Double Verified Ad Suite (15–30 Accounts)', 'Large TikTok agency suite (15–30 ad accounts).', 3990, 5990, 0, false,
                ['15–30 ad accounts', 'Dedicated 24/7 support'],
                'Large TikTok agency ad suite with 15–30 ad accounts. Edit this description in the admin panel to list exactly what is included.'.$note, $bmFields],
            [$tik, 'TikTok Agency Account – Ultra Power Double Verified Ad Suite BD (15–30 Accounts)', 'Large TikTok agency suite, BD (15–30 ad accounts).', 3990, 5990, 1, false,
                ['15–30 ad accounts', 'Dedicated 24/7 support'],
                'Large TikTok agency ad suite (BD) with 15–30 ad accounts. Edit this description in the admin panel to list exactly what is included.'.$note, $bmFields],
            // ---- Recommended after LLC formation (placeholder prices: set the real ones in Admin) ----
            [$setup, 'Stripe Account Opening (USA)', 'We guide you through opening a Stripe account for your US LLC.', 149, null, null, false,
                ['Stripe account setup for your LLC', 'Business profile and verification guidance', 'Support until the account is submitted'],
                'Step-by-step help to open and submit a Stripe account for your US LLC. Approval is decided by Stripe and is not guaranteed. Placeholder price: set the real price in Admin.'.$note, []],
            [$setup, 'ITIN Application Service', 'Help preparing your ITIN (W-7) application.', 199, null, null, false,
                ['W-7 form preparation', 'Document checklist and guidance', 'Submission support'],
                'We prepare your ITIN application (Form W-7) and guide you through the submission. Processing and approval are decided by the IRS. Placeholder price: set the real price in Admin.'.$note, []],
            [$setup, 'USA Physical Resident Address (1 Year)', 'A real US street address for your LLC and mail.', 149, null, null, false,
                ['US physical street address', 'Mail receiving and scanning', '12 months'],
                'A US physical address you can use for your LLC, bank and payment accounts, with mail receiving and scanning for one year. Placeholder price: set the real price in Admin.'.$note, []],

            [$meta, 'Verified Business Manager – Ready Stock', 'Ready verified Business Manager. Delivered right after payment when in stock.', 1490, null, 0, true,
                ['Verified Business Manager', 'Instant delivery when in stock', 'Pre-order when out of stock', 'Support after delivery'],
                'Ready-made verified Business Manager. If it is in stock you receive it right after payment; if not, place a pre-order and we will deliver it as soon as it is ready. Placeholder price: set the real price in Admin.'.$note, []],
            [$meta, 'Unverified Business Manager – Premium Package', 'Business Manager with an ad account and setup support.', 2290, 2790, 2, true,
                ['Unverified Business Manager', 'Ad account included', 'Facebook ID support', 'Help setting up required documents', 'Setup & technical support'],
                'A professional Facebook advertising setup: an unverified Business Manager with an ad account, help preparing required documents, and setup and technical support.'.$note, $bmFields],
            [$meta, 'Custom Verified Business Manager (Premium)', 'Business Manager verified under your business name.', 2490, null, 0, false,
                ['Custom Business Manager', 'Verification under your business name', 'Safe & secure configuration', 'Ready for ads and growth'],
                'Business Manager with custom verification under your business name.'.$note, $bmFields],
            [$meta, 'Custom Verified Business Manager (Premium Pro)', 'Higher-tier custom verified Business Manager.', 3990, 4490, 0, false,
                ['Custom Business Manager', 'Verification under your business name', 'Safe & secure configuration', 'Ready for ads and growth'],
                'Premium Pro tier of the Custom Verified Business Manager. Edit this description in the admin panel to list exactly what the Pro tier adds.'.$note, $bmFields],
            [$meta, 'Custom Verified Business Manager + Page Verified (Premium)', 'Verified Business Manager plus Facebook Page verification.', 5490, 5990, 0, true,
                ['Custom Verified Business Manager', 'Verification under your business name', 'Facebook Page verification', 'Branding-friendly setup', 'Ready for ads and growth'],
                'Business Manager and Facebook Page verification together, to build brand trust and advertising capability. Does not include a verified Facebook ID.'.$note, $bmFields],

            // ---- more LLC-related services ----
            [$llcCat, 'EIN Application Service', 'Get your US EIN (tax ID) for your LLC.', 99, null, null, false,
                ['SS-4 preparation', 'Submission support', 'EIN confirmation letter delivery'],
                'We prepare and submit your EIN application and deliver the confirmation letter. Processing is decided by the IRS.', $llcFields],
            [$llcCat, 'LLC Annual Report & Renewal', 'Keep your LLC in good standing.', 149, null, null, false,
                ['Annual report filing', 'State fee handling', 'Compliance reminder'],
                'Annual report and renewal filing so your LLC stays active and in good standing. State fees may apply.', $llcFields],
            [$llcCat, 'Registered Agent Service (1 Year)', 'A US registered agent address for your LLC.', 79, null, null, false,
                ['Registered agent for 1 year', 'Legal mail scanning & forwarding', 'Renewal reminder'],
                'Annual registered agent service for your LLC.', $llcFields],
        ];

        foreach ($list as [$cat, $title, $short, $price, $compare, $stock, $featured, $features, $desc, $fields]) {
            $p = Product::firstOrCreate(['slug' => Str::slug($title)], [
                'category_id' => $cat->id, 'type' => $cat->slug === 'llc-formation' ? 'llc_package' : 'service',
                'title' => $title, 'short_description' => $short, 'description' => $desc, 'price' => $price,
                'compare_price' => $compare, 'stock' => $stock, 'features' => $features,
                'delivery_info' => 'Delivered within the agreed time; progress tracked in your dashboard',
                'is_featured' => $featured, 'is_active' => true, 'created_by' => $admin?->id,
            ]);
            if (! $p->wasRecentlyCreated) {
                continue;
            }
            foreach ($fields as $i => [$label, $type, $req]) {
                $p->formFields()->create(['label' => $label, 'name' => Str::slug($label, '_'), 'type' => $type, 'is_required' => $req, 'sort_order' => $i]);
            }
        }

        Product::whereIn('slug', ['llc-starter-package', 'llc-bank-package', 'llc-tax-compliance-package', 'llc-complete-package', 'llc-pro-package', 'llc-premium-package', 'llc-ein-us-bank-account-bundle'])->update(['ask_state' => true]);
        Product::whereIn('slug', ['stripe-account-opening-usa', 'itin-application-service', 'usa-physical-resident-address-1-year', 'us-business-bank-account-opening'])->update(['collect_info' => true]);

        // Split the combined deposit methods into separate ones (only touches untouched placeholder text)
        $pmDefs = [
            'binance' => ['Binance Pay', 'crypto', "Binance Pay ID: 000000000\nSend the amount, then paste your Binance order ID below. Replace this ID in Admin → Payment methods.", 1],
            'usdt' => ['USDT (TRC20)', 'crypto', "USDT (TRC20) address:\nPASTE-ADDRESS-HERE\nSend only USDT on the TRC20 network, then paste the transaction hash (TXID) below. Replace this address in Admin → Payment methods.", 2],
            'bdt' => ['bKash', 'bdt', "bKash (Personal): 01XXXXXXXXX\nUse Send Money, then paste the transaction ID below. Replace this number in Admin → Payment methods.", 3],
            'nagad' => ['Nagad', 'bdt', "Nagad (Personal): 01XXXXXXXXX\nUse Send Money, then paste the transaction ID below. Replace this number in Admin → Payment methods.", 4],
        ];
        foreach ($pmDefs as $code => [$name, $driver, $ins, $sort]) {
            $pm = \App\Models\PaymentMethod::firstOrNew(['code' => $code]);
            if (! $pm->exists) {
                $pm->fill(['name' => $name, 'instructions' => $ins, 'is_active' => true, 'sort_order' => $sort]);
                $pm->code = $code;
                $pm->driver = $driver;
                $pm->save();
            } elseif (str_contains((string) $pm->instructions, 'Replace these') || in_array($pm->name, ['Binance / Crypto (USDT)', 'BDT — bKash / Nagad / Bank', 'Binance / Crypto', 'BDT'], true)) {
                $pm->update(['name' => $name, 'instructions' => $ins, 'sort_order' => $sort]);
            }
        }
        \App\Models\PaymentMethod::where('code', 'bank')->update(['sort_order' => 0]);
        \App\Models\PaymentMethod::where('code', 'stripe')->update(['sort_order' => 5]);
        \App\Models\PaymentMethod::where('code', 'paypal')->update(['sort_order' => 6]);

        // BDT starting rate (admin can change it in Admin -> Payment methods)
        \App\Models\PaymentMethod::whereIn('code', ['bdt', 'nagad'])->whereNull('rate')->update(['rate' => 125]);
        // Business Manager Verification: ask details after the order
        Product::where('title', 'like', 'Business Manager Verification%')->update(['collect_info' => true]);

        // Business Manager ID is no longer asked on verification services
        \App\Models\ServiceFormField::where('label', 'Business Manager ID')->delete();

        // Delivery behaviour (editable per product in Admin → Products)
        Product::where('category_id', $tik->id)->orWhere('title', 'like', 'Unverified Business Manager%')->orWhere('title', 'like', 'Verified Business Manager%')
            ->update(['auto_deliver' => true, 'allow_preorder' => true]);                 // ready stock: instant delivery, pre-order when empty
        Product::where('title', 'like', 'Custom Verified Business Manager%')
            ->update(['collect_info' => true, 'allow_preorder' => true]);                 // custom BM: ask details after order
        Product::where('type', 'llc_package')->update(['collect_info' => true]);          // LLC: ask details after order
        Product::whereIn('type', ['service', 'llc_package'])->where('auto_deliver', false)->where('slug', 'not like', 'us-esim-%')->update(['collect_info' => true]); // every service: details after purchase

        // No courses on this marketplace: hide every course product
        Product::where('type', 'course')->update(['is_active' => false]);

        // Hide the generic demo products so the store shows only the PayySite-style listings (reversible from Admin → Products).
        Product::whereIn('title', [
            'Freelancing Mastery Course', 'SaaS Landing Page Template', 'Start Your Online Business (E-book)',
            'Invoice Generator Pro', 'Pro Toolkit — Monthly', 'Brand Identity Package', 'Social Media Setup',
        ])->update(['is_active' => false]);
    }
}
