<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** Only two eSIM packages are sold: 300 minutes and Unlimited minutes (calls need minutes). The text-only package is switched off. */
return new class extends Migration
{
    public function up(): void
    {
        Product::where('slug', 'us-esim-unlimited-text')->update(['is_active' => false]);
    }

    public function down(): void
    {
        Product::where('slug', 'us-esim-unlimited-text')->update(['is_active' => true]);
    }
};
