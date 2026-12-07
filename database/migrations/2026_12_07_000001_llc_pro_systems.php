<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('referral_code', 16)->nullable()->unique();
            $t->unsignedBigInteger('referred_by')->nullable()->index();
            $t->boolean('referral_rewarded')->default(false);
        });

        Schema::create('consultations', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 190);
            $t->string('phone', 40)->nullable();
            $t->string('country', 80)->nullable();
            $t->string('topic', 80);
            $t->string('preferred_time', 120)->nullable();
            $t->text('message')->nullable();
            $t->string('status', 20)->default('new'); // new, scheduled, done, cancelled
            $t->string('admin_note', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('compliance_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 40); // annual_report, registered_agent, boi, tax_filing, other
            $t->string('title', 190);
            $t->date('due_date');
            $t->string('status', 20)->default('upcoming'); // upcoming, done
            $t->string('notes', 500)->nullable();
            $t->unsignedSmallInteger('last_reminded_days')->nullable(); // 30 / 7 / 1 / 0 already sent
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_items');
        Schema::dropIfExists('consultations');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['referral_code', 'referred_by', 'referral_rewarded']));
    }
};
