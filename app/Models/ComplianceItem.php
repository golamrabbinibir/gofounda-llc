<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplianceItem extends Model
{
    public const TYPES = [
        'annual_report' => 'State annual report',
        'registered_agent' => 'Registered agent renewal',
        'boi' => 'BOI report',
        'tax_filing' => 'Tax filing (e.g. Form 5472)',
        'other' => 'Other',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }

    public function order() { return $this->belongsTo(Order::class); }

    public function daysLeft(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->due_date, false);
    }

    /** overdue | soon | ok | done */
    public function state(): string
    {
        if ($this->status === 'done') {
            return 'done';
        }
        $d = $this->daysLeft();

        return $d < 0 ? 'overdue' : ($d <= 30 ? 'soon' : 'ok');
    }
}
