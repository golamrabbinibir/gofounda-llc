<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** US residential address as an add-on on every LLC package: $320 for a year (regular $400) or $35 per month. */
return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            ['US residential address, 1 year (regular price $400)', 320],
            ['US residential address, monthly ($35 per month, first month now)', 35],
        ];
        foreach (Product::where('type', 'llc_package')->get() as $p) {
            foreach ($rows as [$title, $price]) {
                if (! $p->addons()->where('title', $title)->exists()) {
                    $p->addons()->create(['title' => $title, 'price' => $price]);
                }
            }
        }
    }

    public function down(): void
    {
        \App\Models\ProductAddon::where('title', 'like', 'US residential address,%')->delete();
    }
};
