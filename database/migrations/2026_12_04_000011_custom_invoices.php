<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $t) {
                $t->id();
                $t->string('invoice_no', 30)->unique();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->decimal('total', 14, 2);
                $t->text('note')->nullable();
                $t->string('status', 20)->default('unpaid')->index(); // unpaid, paid, cancelled
                $t->date('due_at')->nullable();
                $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $t->timestamp('paid_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('invoice_items')) {
            Schema::create('invoice_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
                $t->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $t->string('title', 190);
                $t->decimal('price', 14, 2);
                $t->unsignedInteger('qty')->default(1);
                $t->string('kind', 20)->default('service'); // service | download
                $t->string('file_path')->nullable();
                $t->string('original_name')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
