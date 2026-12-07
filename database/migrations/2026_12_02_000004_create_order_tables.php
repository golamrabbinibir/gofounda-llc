<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_no', 30)->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->decimal('subtotal', 14, 2);
            $t->decimal('discount', 14, 2)->default(0);
            $t->decimal('total', 14, 2);
            $t->string('payment_method', 20)->default('wallet');
            $t->string('status', 30)->default('pending')->index();
            $t->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('idempotency_key', 100)->nullable()->unique();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->string('title_snapshot');
            $t->string('type_snapshot', 30);
            $t->decimal('price_snapshot', 14, 2);
            $t->unsignedInteger('qty')->default(1);
            $t->json('addons')->nullable();
            $t->timestamps();
        });

        Schema::create('order_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('order_form_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('order_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->string('status', 20)->default('requested'); // requested, uploaded, approved, rejected
            $t->string('file_path')->nullable();
            $t->string('original_name')->nullable();
            $t->timestamp('uploaded_at')->nullable();
            $t->timestamps();
        });

        // Both internal notes (staff only) and client-visible progress updates.
        Schema::create('order_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->boolean('is_internal')->default(true);
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $t->decimal('amount', 14, 2);
            $t->string('reason')->nullable();
            $t->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('wallet_txn_id', 30)->nullable();
            $t->timestamps();
        });

        Schema::create('download_grants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_file_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('max_downloads')->nullable();
            $t->unsignedInteger('downloads_used')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->boolean('is_revoked')->default(false);
            $t->timestamps();
        });

        Schema::create('download_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('download_grant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['download_logs', 'download_grants', 'refunds', 'order_notes', 'order_documents', 'order_form_responses', 'order_status_history', 'order_items', 'orders'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
