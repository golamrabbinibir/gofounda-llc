<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** Website work is now sold through WhatsApp, not as fixed packages. */
return new class extends Migration
{
    public function up(): void
    {
        Product::whereIn('slug', ['website-starter', 'website-business', 'website-premium', 'professional-business-website'])->update(['is_active' => false]);
    }

    public function down(): void
    {
    }
};
