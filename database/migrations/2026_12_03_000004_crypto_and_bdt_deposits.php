<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_methods', fn (Blueprint $t) => $t->decimal('rate', 10, 2)->nullable()); // BDT per 1 USD
        Schema::table('deposits', function (Blueprint $t) {
            $t->string('currency', 3)->default('USD');
            $t->decimal('original_amount', 14, 2)->nullable(); // amount the client sent in BDT
            $t->decimal('rate', 10, 2)->nullable();            // BDT per 1 USD at the time
        });
    }

    public function down(): void
    {
        Schema::table('deposits', fn (Blueprint $t) => $t->dropColumn(['currency', 'original_amount', 'rate']));
        Schema::table('payment_methods', fn (Blueprint $t) => $t->dropColumn('rate'));
    }
};
