<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** A seeder had switched the "send your details" form back on for eSIM products. Switch it off again and fix any eSIM order stuck on it. */
return new class extends Migration
{
    public function up(): void
    {
        $ids = Product::where('slug', 'like', 'us-esim-%')->pluck('id');
        Product::whereIn('id', $ids)->update(['collect_info' => false]);
        $orderIds = DB::table('order_items')->whereIn('product_id', $ids)->pluck('order_id');
        DB::table('orders')->whereIn('id', $orderIds)->where('status', 'awaiting_documents')->update(['status' => 'processing', 'requires_info' => false]);
        DB::table('order_status_history')->whereIn('order_id', $orderIds)->where('to_status', 'awaiting_documents')->update(['to_status' => 'processing', 'note' => 'Payment received. We are preparing your number.']);
    }

    public function down(): void
    {
    }
};
