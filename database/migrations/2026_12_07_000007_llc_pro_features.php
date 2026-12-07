<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** LLC Pro Package: no debit card and no Stripe setup (those are in Premium). */
return new class extends Migration
{
    public function up(): void
    {
        Product::where('slug', 'llc-pro-package')->update(['features' => ['Incorporation of Your US Company', 'Annual Compliance with the State', 'Registered Agent for One Year', 'Business Address for One Year', 'Mail Forwarding for One Year', 'Employer Identification Number (EIN)', 'Bank Account Application Process', 'Expert Help with Financial Accounts', 'Basic Tax Consultation', 'Operating Agreement']]);
    }

    public function down(): void
    {
    }
};
