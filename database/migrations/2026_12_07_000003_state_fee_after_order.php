<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** State filing fee is paid after the order is placed. Older orders already included it in their total, so they count as paid. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->timestamp('state_fee_paid_at')->nullable());
        DB::table('order_items')->where('state_fee', '>', 0)->update(['state_fee_paid_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('state_fee_paid_at'));
    }
};
