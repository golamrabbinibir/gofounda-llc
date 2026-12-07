<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->boolean('ask_state')->default(false));
        Schema::table('order_items', function (Blueprint $t) {
            $t->string('state')->nullable();
            $t->decimal('state_fee', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['state', 'state_fee']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('ask_state'));
    }
};
