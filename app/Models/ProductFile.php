<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class ProductFile extends Model
{
    protected $fillable = ['product_id', 'original_name', 'stored_path', 'size', 'mime', 'sha256'];

    public function product() { return $this->belongsTo(Product::class); }
}
