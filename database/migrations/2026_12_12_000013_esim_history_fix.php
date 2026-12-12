<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** eSIM orders never wait for documents: fix the timeline of earlier test orders. */
return new class extends Migration
{
    public function up(): void
    {
        $ids = Product::where('slug', 'like', 'us-esim-%')->pluck('id');
        $orderIds = DB::table('order_items')->whereIn('product_id', $ids)->pluck('order_id');
        DB::table('order_status_history')->whereIn('order_id', $orderIds)->where('to_status', 'awaiting_documents')
            ->update(['to_status' => 'processing', 'note' => 'Payment received. We are preparing your number.']);
    }

    public function down(): void
    {
    }
};
