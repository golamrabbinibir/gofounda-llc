<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->boolean('auto_renew')->default(false);
            $t->string('auto_renew_via', 12)->nullable(); // wallet | card
            $t->date('renews_at')->nullable();
            $t->unsignedTinyInteger('renew_tries')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['auto_renew', 'auto_renew_via', 'renews_at', 'renew_tries']));
    }
};
