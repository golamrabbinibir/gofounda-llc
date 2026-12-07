<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockItem extends Model
{
    protected $guarded = [];

    protected function casts(): array { return ['content' => 'encrypted', 'sold_at' => 'datetime']; }

    public function product() { return $this->belongsTo(Product::class); }
}
