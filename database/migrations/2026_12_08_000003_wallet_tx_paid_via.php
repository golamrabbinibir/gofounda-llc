<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $t) {
            $t->string('paid_via', 60)->nullable(); // how the client paid (set when the team adds balance)
            $t->string('payment_ref', 190)->nullable(); // transaction id of that payment
        });
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', fn (Blueprint $t) => $t->dropColumn(['paid_via', 'payment_ref']));
    }
};
