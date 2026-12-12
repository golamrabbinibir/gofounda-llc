<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** First package (300 minutes) starts at $9.50 for 1 month. */
return new class extends Migration
{
    public function up(): void
    {
        $p = Product::where('slug', 'us-esim-300-minutes')->first();
        if (! $p) {
            return;
        }
        $p->update(['price' => 9.50]);
        $p->plans()->where('days', 30)->update(['price' => 9.50]);
        $p->plans()->where('days', 180)->update(['price' => 49.99]);
        $p->plans()->where('days', 365)->update(['price' => 89.99]);
    }

    public function down(): void
    {
    }
};
