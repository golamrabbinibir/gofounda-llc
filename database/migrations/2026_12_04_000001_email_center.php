<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_templates')) {
            Schema::create('email_templates', function (Blueprint $t) {
                $t->id();
                $t->string('key')->unique();
                $t->string('subject')->nullable();
                $t->string('heading')->nullable();
                $t->text('body')->nullable();
                $t->string('button_text')->nullable();
                $t->boolean('is_enabled')->default(true);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $t) {
                $t->string('key')->primary();
                $t->text('value')->nullable();
            });
        }

        if (! Schema::hasColumn('email_logs', 'body')) {
            Schema::table('email_logs', function (Blueprint $t) {
                $t->longText('body')->nullable();
                $t->string('template', 60)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('app_settings');
    }
};
