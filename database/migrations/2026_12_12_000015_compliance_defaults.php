<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Defaults: registered agent / business address = Pay only. State annual report = Pay + Mark done, then Processing. Applies to open items that have no bill yet. */
return new class extends Migration
{
    public function up(): void
    {
        $open = fn () => DB::table('compliance_items')->where('status', '!=', 'done')->whereNull('invoice_id');
        $open()->whereIn('type', ['registered_agent', 'business_address'])->update(['allow_pay' => true, 'allow_mark' => false]);
        $open()->where('type', 'annual_report')->update(['allow_pay' => true, 'allow_mark' => true, 'review' => true]);
    }

    public function down(): void
    {
    }
};
