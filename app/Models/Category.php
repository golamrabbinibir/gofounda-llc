<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


#[\Illuminate\Database\Eloquent\Attributes\ScopedBy([\App\Models\Scopes\SiteScope::class])]
class Category extends Model
{
    protected $fillable = ['parent_id', 'name', 'slug', 'icon', 'sort_order', 'is_active', 'show_on_home'];

    protected function casts(): array { return ['is_active' => 'boolean', 'show_on_home' => 'boolean']; }

    /** Public page of this category (LLC and Business Bank have their own landing pages). */
    public function publicUrl(): string
    {
        return match ($this->slug) {
            'llc-formation' => route('llc'),
            'us-banking-services' => route('bank'),
            default => route('category', $this->slug),
        };
    }

    public function products() { return $this->hasMany(Product::class); }
}
