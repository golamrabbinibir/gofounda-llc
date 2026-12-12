<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Order extends Model
{
    protected $guarded = [];

    public const STATUSES = ['pending' => 'Pending', 'payment_processing' => 'Payment Processing', 'processing' => 'Processing', 'awaiting_documents' => 'Awaiting Documents', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'];

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2', 'completed_at' => 'datetime', 'info_submitted_at' => 'datetime', 'requires_info' => 'boolean', 'auto_renew' => 'boolean', 'renews_at' => 'date', 'delivery_content' => 'encrypted'];
    }

    /** LLC formation journey: step => [title, what happens, typical time]. */
    public const LLC_STAGES = [
        1 => ['Order received', 'We have your order and payment.', 'Instant'],
        2 => ['Your details & documents', 'You send your LLC details and ID documents on the order page.', 'Same day'],
        3 => ['Name availability check', 'We check that your LLC name is available in your state.', '1 business day'],
        4 => ['Filing with the state', 'We prepare and file your Articles of Organization.', '1-3 business days'],
        5 => ['State approval', 'The state reviews and approves your LLC.', 'Depends on the state'],
        6 => ['EIN application', 'We apply for your EIN (tax number) with the IRS.', '1-5 business days'],
        7 => ['Documents delivered', 'Your LLC documents are ready on your order page.', 'Done'],
    ];

    /** How the customer paid: Account balance, Card (Stripe) or Crypto. */
    public function paidViaLabel(): string
    {
        return ['card' => 'Card (Stripe)', 'crypto' => 'Crypto'][$this->paid_via] ?? 'Account balance';
    }

    public function hasStateFeeDue(): bool
    {
        return $this->items->contains(fn ($it) => $it->stateFeeDue());
    }

    public function isLlc(): bool
    {
        return $this->items->first()?->type_snapshot === 'llc_package';
    }

    /** The Premium Mailbox is a separate purchase: only US address / mailbox orders have it, not LLC packages by themselves. */
    public function hasMailbox(): bool
    {
        $it = $this->items->first();
        if (! $it || $it->type_snapshot === 'llc_package') {
            return false;
        }
        $t = mb_strtolower((string) $it->title_snapshot);

        return $it->product?->category?->slug === 'us-address-services' || str_contains($t, 'us address') || str_contains($t, 'mailbox') || str_contains($t, 'physical resident address');
    }

    /** All of a user's paid orders that come with a mailbox. */
    public static function mailboxOrdersFor(int $userId)
    {
        return static::where('user_id', $userId)->whereNotIn('status', ['cancelled', 'refunded', 'pending', 'payment_processing'])
            ->with('items.product.category')->latest()->get()->filter(fn ($o) => $o->hasMailbox())->values();
    }

    /** The step in progress right now (8 = everything done). */
    public function llcStep(): int
    {
        if ($this->status === 'completed') {
            return 8;
        }

        return max((int) $this->process_stage, $this->info_submitted_at ? 3 : 2);
    }

    public function user() { return $this->belongsTo(User::class); }
    public function staff() { return $this->belongsTo(User::class, 'assigned_staff_id'); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function history() { return $this->hasMany(OrderStatusHistory::class)->orderBy('id'); }
    public function responses() { return $this->hasMany(OrderFormResponse::class); }
    /** The LLC's name as the client typed it (falls back to the package title), so bills and reminders say which company they are for. */
    public function companyName(): string
    {
        $r = $this->responses->first(fn ($x) => strtolower($x->label) === 'preferred llc name');

        return $r?->value ?: ($this->items->first()?->title_snapshot ?: 'Your LLC');
    }

    public function llcServices() { return $this->hasMany(LlcService::class); }
    public function mailbox() { return $this->hasMany(MailboxItem::class)->latest('received_at'); }
    public function documents() { return $this->hasMany(OrderDocument::class); }
    public function notes() { return $this->hasMany(OrderNote::class)->latest('id'); }
    public function grants() { return $this->hasMany(DownloadGrant::class); }
    public function refund() { return $this->hasOne(Refund::class); }

    /** Who changed this order last: the team member's name, or "Automatic" when the system delivered it. */
    public function modifiedBy(): ?string
    {
        $h = $this->history->reverse()->first(fn ($h) => $h->changed_by && $h->changed_by !== $this->user_id && $h->user && $h->user->isStaffOrAdmin());
        if ($h) {
            return $h->user->name;
        }

        return $this->status === 'completed' ? 'Automatic' : null;
    }

    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }

    public function progressPercent(): int
    {
        return match ($this->status) {
            'pending', 'payment_processing' => 10,
            'processing' => 30,
            'awaiting_documents' => 45,
            'in_progress' => 70,
            'completed' => 100,
            default => 0,
        };
    }
}
