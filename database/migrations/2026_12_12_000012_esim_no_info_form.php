<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** eSIM numbers need no "send your details" form: after payment the order simply shows Processing. */
return new class extends Migration
{
    public function up(): void
    {
        $ids = Product::where('slug', 'like', 'us-esim-%')->pluck('id');
        Product::whereIn('id', $ids)->update(['collect_info' => false]);
        $orderIds = DB::table('order_items')->whereIn('product_id', $ids)->pluck('order_id');
        DB::table('orders')->whereIn('id', $orderIds)->where('status', 'awaiting_documents')->update(['status' => 'processing', 'requires_info' => false]);
    }

    public function down(): void
    {
    }
};
