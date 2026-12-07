<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->boolean('auto_deliver')->default(false);   // instant delivery from stock items
            $t->boolean('allow_preorder')->default(false); // can be ordered when out of stock
            $t->boolean('collect_info')->default(false);   // ask client for details after ordering
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->boolean('requires_info')->default(false);
            $t->timestamp('info_submitted_at')->nullable();
            $t->text('delivery_content')->nullable();
        });
        Schema::create('stock_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->text('content');
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('sold_at')->nullable();
            $t->timestamps();
            $t->index(['product_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_items');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['requires_info', 'info_submitted_at', 'delivery_content']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['auto_deliver', 'allow_preorder', 'collect_info']));
    }
};
