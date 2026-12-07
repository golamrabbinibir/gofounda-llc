<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPlan extends Model
{
    protected $fillable = ['product_id', 'label', 'days', 'price', 'sort'];

    protected function casts(): array { return ['price' => 'decimal:2']; }

    public function product() { return $this->belongsTo(Product::class); }
}
