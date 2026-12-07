<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/**
 * Three LLC packages: Starter, Pro and Premium (replaces any earlier set).
 * Existing packages are updated in place so past orders keep working.
 * Edit prices and texts later in Admin -> Products.
 */
return new class extends Migration
{
    public function up(): void
    {
        $cat = Category::where('slug', 'llc-formation')->first();
        if (! $cat) {
            return;
        }
        $adminId = User::where('role', 'admin')->value('id') ?? User::value('id');

        $defs = [
            ['slug' => 'llc-starter-package', 'old' => ['llc-starter-package'], 'title' => 'LLC Starter Package', 'price' => 229, 'compare' => 249, 'featured' => false, 'time' => '5–7 business days',
                'short' => 'Everything to start your US company: incorporation, EIN, business address and operating agreement.',
                'features' => ['Incorporation of Your US Company', 'Annual Compliance with the State', 'Registered Agent for One Year', 'Business Address for One Year', 'Mail Forwarding for One Year', 'Employer Identification Number (EIN)', 'Basic Tax Consultation', 'Operating Agreement']],
            ['slug' => 'llc-pro-package', 'old' => ['llc-pro-package', 'llc-bank-package'], 'title' => 'LLC Pro Package', 'price' => 374, 'compare' => 399, 'featured' => true, 'time' => '7–14 business days',
                'short' => 'Starter plus the bank account application, a business debit card and Stripe setup with expert help.',
                'features' => ['Incorporation of Your US Company', 'Annual Compliance with the State', 'Registered Agent for One Year', 'Business Address for One Year', 'Mail Forwarding for One Year', 'Employer Identification Number (EIN)', 'Bank Account Application Process', 'Expert Help with Financial Accounts', 'Basic Tax Consultation', 'Operating Agreement']],
            ['slug' => 'llc-premium-package', 'old' => ['llc-premium-package', 'llc-tax-compliance-package'], 'title' => 'LLC Premium Package', 'price' => 489, 'compare' => 549, 'featured' => false, 'time' => '10–20 business days',
                'short' => 'Pro plus a business bank account opened with a US fintech. The complete launch.',
                'features' => ['Incorporation of Your US Company', 'Annual Compliance with the State', 'Registered Agent for One Year', 'Business Address for One Year', 'Mail Forwarding for One Year', 'Employer Identification Number (EIN)', 'Bank Account Application Process', 'Business Bank Account (Fintech)', 'Business Debit Card', 'Expert Help with Financial Accounts', 'Basic Tax Consultation', 'Stripe Setup with Expert Help', 'Operating Agreement']],
        ];

        $keep = [];
        foreach ($defs as $def) {
            $p = Product::whereIn('slug', $def['old'])->orderBy('id')->first();
            $data = [
                'category_id' => $cat->id, 'type' => 'llc_package', 'title' => $def['title'], 'slug' => $def['slug'],
                'short_description' => $def['short'],
                'description' => $def['short']."\n\nBank and Stripe approvals are decided by the bank or provider. The state filing fee is paid after you order.",
                'price' => $def['price'], 'compare_price' => $def['compare'], 'features' => $def['features'], 'processing_time' => $def['time'],
                'is_featured' => $def['featured'], 'is_active' => true, 'ask_state' => true, 'collect_info' => true,
                'delivery_info' => 'Progress tracked in your dashboard',
            ];
            if ($p) {
                $p->update($data);
            } else {
                $p = Product::create($data + ['created_by' => $adminId]);
            }
            $keep[] = $p->id;
        }

        // The extra package from the earlier four-package set is switched off.
        Product::where('slug', 'llc-complete-package')->update(['is_active' => false, 'type' => 'service']);
        // Anything else typed as a package becomes a normal service.
        Product::where('type', 'llc_package')->whereNotIn('id', $keep)->update(['type' => 'service']);
    }

    public function down(): void
    {
    }
};
