<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('icon', 20)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('type', 30)->index(); // digital, course, software, template, ebook, subscription, service, llc_package
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('short_description', 400)->nullable();
            $t->longText('description')->nullable();
            $t->decimal('price', 14, 2);
            $t->decimal('compare_price', 14, 2)->nullable();
            $t->string('thumbnail')->nullable();
            $t->json('features')->nullable();
            $t->string('delivery_info')->nullable();
            $t->string('processing_time')->nullable();
            $t->integer('stock')->nullable(); // null = unlimited
            $t->unsignedInteger('download_limit')->nullable();
            $t->unsignedInteger('download_expiry_days')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->string('meta_title')->nullable();
            $t->string('meta_description')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('product_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('original_name');
            $t->string('stored_path');
            $t->unsignedBigInteger('size')->default(0);
            $t->string('mime')->nullable();
            $t->string('sha256', 64)->nullable();
            $t->timestamps();
        });

        Schema::create('product_addons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->decimal('price', 14, 2);
            $t->timestamps();
        });

        Schema::create('service_form_fields', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->string('name', 60);
            $t->string('type', 20)->default('text'); // text, textarea, select, email, number
            $t->json('options')->nullable();
            $t->boolean('is_required')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_form_fields');
        Schema::dropIfExists('product_addons');
        Schema::dropIfExists('product_files');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
