<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** List price shown struck through, with the discounted price customers pay. */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([['llc-starter-package', 249, 229], ['llc-pro-package', 399, 374], ['llc-premium-package', 549, 489]] as [$slug, $list, $pay]) {
            Product::where('slug', $slug)->update(['compare_price' => $list, 'price' => $pay]);
        }
    }

    public function down(): void
    {
    }
};
