<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->boolean('show_on_home')->default(true);
        });
        // LLC formation has its own page now, so it is not mixed into the home page list by default.
        DB::table('categories')->whereIn('slug', ['llc-formation', 'us-banking-services', 'us-business-setup', 'ip-proxy', 'esim-sim', 'business-manager-verification', 'account-recovery-appeals', 'stripe-payment-setup', 'itin-tax-services', 'us-address-services'])->update(['show_on_home' => false]);
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('show_on_home'));
    }
};
