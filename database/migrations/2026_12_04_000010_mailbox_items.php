<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('mailbox_items')) {
            return;
        }
        Schema::create('mailbox_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title', 190);
            $t->string('sender', 190)->nullable();
            $t->text('note')->nullable();
            $t->string('file_path')->nullable();
            $t->string('original_name')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mailbox_items');
    }
};
