<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llc_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30); // registered_agent | business_address
            $t->text('details')->nullable(); // business address text
            $t->date('started_at');
            $t->date('renews_at');
            $t->decimal('renewal_price', 14, 2)->nullable();
            $t->timestamps();
            $t->unique(['order_id', 'type']);
        });
        Schema::table('invoices', function (Blueprint $t) {
            $t->foreignId('llc_service_id')->nullable()->constrained('llc_services')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropConstrainedForeignId('llc_service_id');
        });
        Schema::dropIfExists('llc_services');
    }
};
