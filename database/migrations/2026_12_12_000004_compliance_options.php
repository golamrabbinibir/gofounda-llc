<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compliance_items', function (Blueprint $t) {
            $t->boolean('allow_pay')->default(false);   // client can pay our bill
            $t->boolean('allow_mark')->default(true);   // client can mark it done (paid/handled on their own)
            $t->boolean('review')->default(false);      // after pay / mark done: "Processing" until admin completes (and may attach a document)
            $t->string('file_path')->nullable();
            $t->string('original_name')->nullable();
            $t->timestamp('submitted_at')->nullable();
        });
        DB::table('compliance_items')->where('action', 'bill')->update(['allow_pay' => true, 'allow_mark' => false]);
        DB::table('compliance_items')->where('action', 'none')->update(['allow_mark' => false]);
    }

    public function down(): void
    {
        Schema::table('compliance_items', fn (Blueprint $t) => $t->dropColumn(['allow_pay', 'allow_mark', 'review', 'file_path', 'original_name', 'submitted_at']));
    }
};
