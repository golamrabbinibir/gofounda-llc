<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class DownloadGrant extends Model
{
    protected $guarded = [];

    protected function casts(): array { return ['expires_at' => 'datetime', 'is_revoked' => 'boolean']; }

    public function file() { return $this->belongsTo(ProductFile::class, 'product_file_id'); }
    public function order() { return $this->belongsTo(Order::class); }
    public function logs() { return $this->hasMany(DownloadLog::class); }

    public function isUsable(): bool
    {
        if ($this->is_revoked) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->max_downloads !== null && $this->downloads_used >= $this->max_downloads) return false;
        return true;
    }
}
