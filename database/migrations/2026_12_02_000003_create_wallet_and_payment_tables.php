<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->decimal('balance', 14, 2)->default(0);
            $t->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT wallets_balance_non_negative CHECK (balance >= 0)');
        }

        // Append-only ledger: rows are never updated or deleted.
        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('txn_id', 30)->unique();
            $t->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('type', 20)->index(); // deposit, purchase, refund, admin_credit, admin_debit
            $t->string('direction', 6); // credit, debit
            $t->decimal('amount', 14, 2);
            $t->decimal('balance_before', 14, 2);
            $t->decimal('balance_after', 14, 2);
            $t->string('reference_type', 40)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('idempotency_key', 100)->nullable()->unique();
            $t->string('note')->nullable();
            $t->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('payment_methods', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique(); // stripe, paypal, bank
            $t->string('name');
            $t->string('driver', 30);
            $t->text('config')->nullable(); // encrypted JSON
            $t->text('instructions')->nullable();
            $t->boolean('is_active')->default(false);
            $t->decimal('fee_percent', 5, 2)->default(0);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('deposits', function (Blueprint $t) {
            $t->id();
            $t->string('deposit_no', 30)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $t->decimal('amount', 14, 2);
            $t->string('gateway_ref')->nullable()->unique();
            $t->string('user_reference')->nullable();
            $t->string('proof_file')->nullable();
            $t->string('status', 20)->default('pending')->index(); // pending, approved, rejected, failed
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('admin_note')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_events', function (Blueprint $t) {
            $t->id();
            $t->string('gateway', 20);
            $t->string('event_id')->unique();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
