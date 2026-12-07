<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $t) {
            $t->json('meta')->nullable(); // LLC order intent for payments made from the order wizard
        });
    }

    public function down(): void
    {
        Schema::table('deposits', fn (Blueprint $t) => $t->dropColumn('meta'));
    }
};
