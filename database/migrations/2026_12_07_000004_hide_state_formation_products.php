<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** The customer picks the state when ordering a package, so separate per-state formation products are not needed. */
return new class extends Migration
{
    public function up(): void
    {
        Product::whereIn('slug', ['wyoming-llc-formation', 'delaware-llc-formation', 'new-mexico-llc-formation'])->update(['is_active' => false]);
    }

    public function down(): void
    {
        Product::whereIn('slug', ['wyoming-llc-formation', 'delaware-llc-formation', 'new-mexico-llc-formation'])->update(['is_active' => true]);
    }
};
