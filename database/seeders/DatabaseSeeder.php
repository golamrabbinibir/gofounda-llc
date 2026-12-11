<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductFile;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $wallet = app(WalletService::class);

        // ---- Users ----
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@example.com')]);
        $admin->name = 'Site Admin';
        $admin->password = env('ADMIN_PASSWORD', 'Admin@12345');
        $admin->role = 'super_admin';
        $admin->status = 'active';
        $admin->email_verified_at = now();
        $admin->save();
        $wallet->walletFor($admin);

        // Demo client only on a local machine, never on the live site.
        $client = User::firstOrNew(['email' => 'client@example.com']);
        if (app()->environment('local') && ! $client->exists) {
            $client->name = 'Demo Client';
            $client->password = 'Client@12345';
            $client->role = 'client';
            $client->status = 'active';
            $client->email_verified_at = now();
            $client->save();
            $wallet->credit($client, 500, 'admin_credit', 'seed', null, 'seed-demo-balance', 'Demo starting balance', $admin->id);
        }

        // ---- Payment methods ----
        foreach ([
            ['bank', 'Manual Bank Transfer', 'bank', true, "Bank: Example Bank\nAccount name: Your Company LLC\nAccount no: 000000000\nSWIFT: EXAMPLEXX\nUse your email as the payment reference."],
            ['stripe', 'Credit / Debit Card (Stripe)', 'stripe', false, null],
            ['paypal', 'PayPal', 'paypal', false, null],
            ['binance', 'Binance Pay', 'crypto', true, "Binance Pay ID: 000000000\nSend the amount, then paste your Binance order ID below. Replace this ID in Admin → Payment methods."],
            ['usdt', 'USDT (TRC20)', 'crypto', true, "USDT (TRC20) address:\nPASTE-ADDRESS-HERE\nSend only USDT on the TRC20 network, then paste the transaction hash (TXID) below. Replace this address in Admin → Payment methods."],
            ['bdt', 'bKash', 'bdt', true, "bKash (Personal): 01XXXXXXXXX\nUse Send Money, then paste the transaction ID below. Replace this number in Admin → Payment methods."],
            ['nagad', 'Nagad', 'bdt', true, "Nagad (Personal): 01XXXXXXXXX\nUse Send Money, then paste the transaction ID below. Replace this number in Admin → Payment methods."],
        ] as $i => [$code, $name, $driver, $active, $ins]) {
            PaymentMethod::firstOrCreate(['code' => $code], ['name' => $name, 'driver' => $driver, 'is_active' => $active, 'instructions' => $ins, 'sort_order' => $i]);
        }

        // ---- Categories ----
        $cats = [];
        foreach ([['Online Courses', '🎓'], ['Software & Tools', '🧰'], ['Website Templates', '🖥'], ['E-books & Guides', '📘'], ['Subscriptions', '🔁'], ['Business & Marketing', '📣'], ['LLC Formation', '🏢']] as $i => [$n, $ic]) {
            $cats[$n] = Category::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($n)], ['name' => $n, 'icon' => $ic, 'sort_order' => $i, 'is_active' => true]);
        }

        if (Product::count() === 0) {
            $this->products($cats, $admin);
        }

        // Extra services (Meta, LLC, banking) — idempotent
        $this->call(ServicesSeeder::class);
        $this->call(PayysiteListingsSeeder::class);
        $this->call(NetworkProductsSeeder::class);
        $this->call(ServiceCategoriesSeeder::class);

        // Sample LLC orders, payments and deadlines for the local demo client (never on the live site).
        if (app()->environment('local') && ($demoClient = User::where('email', 'client@example.com')->first())) {
            app(\App\Services\DemoService::class)->seedClient($demoClient);
        }

        // ---- Pages ----
        foreach (array_map(fn ($slug, $p) => [$slug, $p[0], $p[1]], array_keys(config('llc_policies')), config('llc_policies')) as [$slug, $title, $content]) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'content' => $content]);
        }

        if (Faq::count() === 0) {
            foreach ([
                ['How does the wallet work?', 'Add balance once using any enabled payment method, then pay for any product or service instantly from that balance.'],
                ['How do I receive digital products?', 'Right after payment your order completes automatically and the files appear in My Downloads.'],
                ['How long does LLC formation take?', 'Each package lists its processing time. You can follow progress and upload documents from your dashboard.'],
                ['Can I get a refund?', 'See our Refund Policy. Approved refunds are returned to your wallet.'],
            ] as $i => [$q, $a]) {
                Faq::create(['question' => $q, 'answer' => $a, 'sort_order' => $i]);
            }
        }
    }

    private function products(array $cats, User $admin): void
    {
        $mk = function (string $cat, string $type, string $title, string $short, float $price, array $extra = []) use ($cats, $admin) {
            return Product::create($extra + [
                'category_id' => $cats[$cat]->id, 'type' => $type, 'title' => $title,
                'slug' => \Illuminate\Support\Str::slug($title), 'short_description' => $short,
                'description' => $short."\n\nThis is demo content. Edit it from the admin panel.",
                'price' => $price, 'is_active' => true, 'created_by' => $admin->id,
            ]);
        };
        $attach = function (Product $p, string $name, string $body) {
            $path = 'products/'.$p->id.'/'.\Illuminate\Support\Str::random(24).'.txt';
            Storage::put($path, $body);
            ProductFile::create(['product_id' => $p->id, 'original_name' => $name, 'stored_path' => $path, 'size' => strlen($body), 'mime' => 'text/plain', 'sha256' => hash('sha256', $body)]);
        };

        $p = $mk('Online Courses', 'course', 'Freelancing Mastery Course', 'Go from zero to your first international client.', 49, ['is_featured' => true, 'features' => ['12 video modules', 'Lifetime access', 'Templates & checklists'], 'delivery_info' => 'Instant access after payment', 'download_limit' => 5]);
        $attach($p, 'freelancing-course-guide.txt', "Demo course material.\nReplace with your real course files from the admin panel.");

        $p = $mk('Website Templates', 'template', 'SaaS Landing Page Template', 'Modern responsive landing page, ready to customise.', 29, ['is_featured' => true, 'features' => ['Responsive HTML/CSS', '5 page layouts', 'Free updates'], 'delivery_info' => 'Instant download', 'download_limit' => 3, 'download_expiry_days' => 30]);
        $attach($p, 'saas-template.txt', 'Demo template file.');

        $p = $mk('E-books & Guides', 'ebook', 'Start Your Online Business (E-book)', 'A practical 80-page guide.', 12, ['is_featured' => true, 'delivery_info' => 'Instant PDF download']);
        $attach($p, 'online-business-ebook.txt', 'Demo e-book file.');

        $p = $mk('Software & Tools', 'software', 'Invoice Generator Pro', 'Create professional invoices in seconds.', 39, ['features' => ['Unlimited invoices', 'PDF export', 'Windows & Mac']]);
        $attach($p, 'invoice-generator-installer.txt', 'Demo software installer placeholder.');

        $mk('Subscriptions', 'subscription', 'Pro Toolkit — Monthly', 'Access to the premium toolkit, billed monthly.', 9.99, ['features' => ['All tools', 'Priority support']]);

        $s = $mk('Business & Marketing', 'service', 'Brand Identity Package', 'Logo, colours and brand guide.', 199, ['is_featured' => true, 'processing_time' => '5–7 business days', 'features' => ['3 logo concepts', 'Brand guide PDF', 'Source files']]);
        foreach ([['Business Name', 'text', true], ['Industry', 'text', true], ['Describe your brand', 'textarea', false]] as $i => [$l, $t, $r]) {
            $s->formFields()->create(['label' => $l, 'name' => \Illuminate\Support\Str::slug($l, '_'), 'type' => $t, 'is_required' => $r, 'sort_order' => $i]);
        }
        $s->addons()->create(['title' => 'Social media kit', 'price' => 49]);

        $mk('Business & Marketing', 'service', 'Social Media Setup', 'Profiles, banners and a 30-day content plan.', 99, ['processing_time' => '3–5 business days']);

        foreach ([
            ['LLC Starter Package', 229, 'Everything to start your US company: incorporation, EIN, business address and operating agreement.', '5–7 business days', ['Incorporation of Your US Company', 'Annual Compliance with the State', 'Registered Agent for One Year', 'Business Address for One Year', 'Mail Forwarding for One Year', 'Employer Identification Number (EIN)', 'Basic Tax Consultation', 'Operating Agreement'], 249],
            ['LLC Pro Package', 374, 'Starter plus the bank account application, a business debit card and Stripe setup with expert help.', '7–14 business days', ['Incorporation of Your US Company', 'Annual Compliance with the State', 'Registered Agent for One Year', 'Business Address for One Year', 'Mail Forwarding for One Year', 'Employer Identification Number (EIN)', 'Bank Account Application Process', 'Expert Help with Financial Accounts', 'Basic Tax Consultation', 'Operating Agreement'], 399],
            ['LLC Premium Package', 489, 'Pro plus a business bank account opened with a US fintech. The complete launch.', '10–20 business days', ['Incorporation of Your US Company', 'Annual Compliance with the State', 'Registered Agent for One Year', 'Business Address for One Year', 'Mail Forwarding for One Year', 'Employer Identification Number (EIN)', 'Bank Account Application Process', 'Business Bank Account (Fintech)', 'Business Debit Card', 'Expert Help with Financial Accounts', 'Basic Tax Consultation', 'Stripe Setup with Expert Help', 'Operating Agreement'], 549],
        ] as [$title, $price, $short, $time, $features, $compare]) {
            $l = $mk('LLC Formation', 'llc_package', $title, $short, $price, ['processing_time' => $time, 'features' => $features, 'compare_price' => $compare, 'delivery_info' => 'Progress tracked in your dashboard']);
            foreach ([['Desired LLC name', 'text', true], ['Alternate LLC name', 'text', false], ['State of formation', 'select', true], ['Owner full legal name', 'text', true], ['Business activity', 'textarea', true]] as $i => [$lab, $t, $r]) {
                $l->formFields()->create(['label' => $lab, 'name' => \Illuminate\Support\Str::slug($lab, '_'), 'type' => $t, 'options' => $t === 'select' ? ['Wyoming', 'Delaware', 'New Mexico', 'Florida', 'Texas'] : null, 'is_required' => $r, 'sort_order' => $i]);
            }
            $l->addons()->create(['title' => 'Registered agent (extra year)', 'price' => 79]);
            $l->addons()->create(['title' => 'Business bank account assistance', 'price' => 99]);
            $l->addons()->create(['title' => 'US residential address, 1 year (regular price $400)', 'price' => 320]);
            $l->addons()->create(['title' => 'US residential address, monthly ($35 per month, first month now)', 'price' => 35]);
        }
    }
}
