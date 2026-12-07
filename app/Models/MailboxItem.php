<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One piece of mail received at a client's US address (virtual mailbox), scanned and uploaded by the team. */
class MailboxItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['received_at' => 'datetime', 'read_at' => 'datetime'];
    }

    public function order() { return $this->belongsTo(Order::class); }
}
