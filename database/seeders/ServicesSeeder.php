<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Meta (Facebook) services, extra LLC packages and US banking services.
 * Safe to run many times: products are matched by slug and never duplicated.
 * PRICES ARE PLACEHOLDERS — edit them in Admin → Products.
 */
class ServicesSeeder extends Seeder
{
    private const SAFETY = "\n\nSecurity note: never send us your account password. If access is needed we will guide you to share access through the platform's official tools.";

    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $cat = fn (string $name, string $icon, int $order) => Category::firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'icon' => $icon, 'sort_order' => $order, 'is_active' => true]
        );
        $meta = $cat('Facebook & Meta Services', '📘', 20);
        $bank = $cat('US Banking Services', '🏦', 21);
        $llcCat = $cat('LLC Formation', '🏢', 6);

        $fields = [
            'bm' => [['Legal business name', 'text', true], ['Business website', 'text', false], ['Business country', 'text', true], ['Contact email', 'email', true], ['Anything we should know?', 'textarea', false]],
            'recovery' => [['Facebook profile or ad account link / ID', 'text', true], ['Reason shown for the restriction', 'textarea', true], ['Date it was restricted', 'text', false], ['Contact email', 'email', true], ['Anything we should know?', 'textarea', false]],
            'bank' => [['Full legal name', 'text', true], ['LLC name', 'text', true], ['EIN (if you have one)', 'text', false], ['Country of residence', 'text', true], ['Preferred account type', 'select', true], ['Anything we should know?', 'textarea', false]],
            'llc' => [['Desired LLC name', 'text', true], ['Alternate LLC name', 'text', false], ['State of formation', 'select', true], ['Owner full legal name', 'text', true], ['Business activity', 'textarea', true]],
        ];

        $list = [
            // ---- Business Manager verification ----
            [$meta, 'service', 'Business Manager Verification — Basic', 'Guided submission of your Meta Business verification.', 49, '3–5 business days', true, 'bm',
                ['Document review before submission', 'Business verification submission', 'Status follow-up', 'Email support'],
                'We prepare and submit your Business Manager verification and follow up on its status. Approval is decided by Meta and cannot be guaranteed.'.self::SAFETY],
            [$meta, 'service', 'Business Manager Verification — Standard', 'Verification plus profile and website readiness check.', 99, '3–7 business days', true, 'bm',
                ['Everything in Basic', 'Business profile & website readiness check', 'One re-submission if needed', 'Priority support'],
                'Includes a readiness review of your business details and one re-submission if the first attempt needs changes. Approval is decided by Meta.'.self::SAFETY],
            [$meta, 'service', 'Business Manager Verification — Premium', 'Full-service verification with extended follow-up.', 199, '5–10 business days', false, 'bm',
                ['Everything in Standard', 'Up to three submissions', 'Dedicated account manager', 'Setup guidance for ad accounts & pages'],
                'Full-service package with extended follow-up and setup guidance. Approval is decided by Meta.'.self::SAFETY],

            // ---- Facebook recovery services ----
            [$meta, 'service', 'Facebook Ad Account Suspension Recovery', 'Appeal support for restricted or disabled ad accounts.', 79, '2–7 business days', true, 'recovery',
                ['Review of the restriction reason', 'Appeal preparation & submission', 'Follow-up until a decision', 'Guidance to prevent repeat issues'],
                'We review why your ad account was restricted, prepare the appeal and follow it through. Outcomes are decided by Meta and are not guaranteed.'.self::SAFETY],
            [$meta, 'service', 'Facebook ID (Profile) Recovery', 'Help appealing a disabled or locked personal profile.', 49, '2–7 business days', false, 'recovery',
                ['Case review', 'Appeal preparation & submission', 'Follow-up on the decision'],
                'We help you prepare and submit an appeal for a disabled or locked profile. Outcomes are decided by Meta and are not guaranteed.'.self::SAFETY],
            [$meta, 'service', 'Business Manager Restriction Appeal', 'Appeal support for a restricted Business Manager.', 69, '2–7 business days', false, 'recovery',
                ['Restriction review', 'Appeal preparation & submission', 'Status follow-up'],
                'We review the restriction on your Business Manager and handle the appeal process. Outcomes are decided by Meta and are not guaranteed.'.self::SAFETY],

            // ---- More LLC packages ----
            [$llcCat, 'llc_package', 'LLC + EIN + US Bank Account Bundle', 'Formation, EIN and bank-account opening support in one package.', 449, '7–14 business days', true, 'llc',
                ['LLC formation', 'EIN application support', 'US business bank account opening assistance', 'Registered agent (1 year)', 'Dedicated account manager'], 'The complete launch bundle: company, tax ID and banking support. Bank approval is decided by the bank.'],

            // ---- US banking ----
            [$bank, 'service', 'US Business Bank Account Opening', 'Assistance opening a US business bank account for your LLC.', 149, '5–10 business days', true, 'bank',
                ['Bank selection guidance', 'Application preparation', 'Document checklist & review', 'Follow-up until a decision'], 'We guide you through choosing a bank and preparing your application. Account approval is decided solely by the bank.'],
            [$bank, 'service', 'US Bank Account + Debit Card Setup', 'Account opening assistance plus card and payments setup.', 199, '7–14 business days', false, 'bank',
                ['Everything in Account Opening', 'Debit card & online banking setup guidance', 'Payment platform linking guidance'], 'Account opening assistance with card and payment setup guidance. Approval is decided solely by the bank.'],
        ];

        foreach ($list as [$category, $type, $title, $short, $price, $time, $featured, $form, $features, $desc]) {
            $slug = Str::slug($title);
            $p = Product::firstOrCreate(['slug' => $slug], [
                'category_id' => $category->id, 'type' => $type, 'title' => $title, 'short_description' => $short,
                'description' => $desc, 'price' => $price, 'processing_time' => $time, 'features' => $features,
                'delivery_info' => 'Progress tracked live in your dashboard', 'is_featured' => $featured,
                'is_active' => true, 'created_by' => $admin?->id,
            ]);
            if (! $p->wasRecentlyCreated) {
                continue;
            }
            foreach ($fields[$form] as $i => [$label, $ftype, $req]) {
                $options = null;
                if ($ftype === 'select') {
                    $options = $form === 'bank' ? ['Business checking', 'Business checking + savings', 'Multi-currency account'] : ['Wyoming', 'Delaware', 'New Mexico', 'Florida', 'Texas'];
                }
                $p->formFields()->create(['label' => $label, 'name' => Str::slug($label, '_'), 'type' => $ftype, 'options' => $options, 'is_required' => $req, 'sort_order' => $i]);
            }
            if ($type === 'llc_package') {
                $p->addons()->create(['title' => 'Registered agent (extra year)', 'price' => 79]);
            }
            if ($form === 'bank') {
                $p->addons()->create(['title' => 'Priority processing', 'price' => 49]);
            }
        }
    }
}
