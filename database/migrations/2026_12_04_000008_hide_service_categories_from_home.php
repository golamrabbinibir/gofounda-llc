<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One-time: service categories live on the Categories page, not on the home page. Change later in Admin -> Categories. */
    public function up(): void
    {
        if (! Schema::hasColumn('categories', 'show_on_home')) {
            return;
        }
        DB::table('categories')->whereIn('slug', [
            'llc-formation', 'us-banking-services', 'us-business-setup', 'ip-proxy', 'esim-sim',
            'business-manager-verification', 'account-recovery-appeals', 'stripe-payment-setup', 'itin-tax-services', 'us-address-services',
        ])->update(['show_on_home' => false]);
    }

    public function down(): void
    {
    }
};
