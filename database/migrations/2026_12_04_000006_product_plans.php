<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('label', 80);
            $t->unsignedInteger('days')->nullable(); // validity in days (null = no expiry)
            $t->decimal('price', 12, 2);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->string('plan_label', 80)->nullable();
            $t->unsignedInteger('plan_days')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['plan_label', 'plan_days']));
        Schema::dropIfExists('product_plans');
    }
};
