<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compliance_items', function (Blueprint $t) {
            $t->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $t->decimal('price', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('compliance_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('invoice_id');
            $t->dropColumn('price');
        });
    }
};
