<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('paid_via', 20)->nullable(); // wallet | card | crypto
            $t->string('payment_ref', 190)->nullable(); // Stripe transaction id or crypto TXID
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['paid_via', 'payment_ref']));
    }
};
