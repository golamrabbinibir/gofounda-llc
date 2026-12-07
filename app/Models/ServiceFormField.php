<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class ServiceFormField extends Model
{
    protected $fillable = ['product_id', 'label', 'name', 'type', 'options', 'is_required', 'sort_order'];

    protected function casts(): array { return ['options' => 'array', 'is_required' => 'boolean']; }
}
