<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Yearly LLC services: registered agent (renews yearly) and the business address (renews with it). */
class LlcService extends Model
{
    public const TYPES = ['registered_agent' => 'Registered Agent Service', 'business_address' => 'Business Address'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['started_at' => 'date', 'renews_at' => 'date', 'renewal_price' => 'decimal:2'];
    }

    public function order() { return $this->belongsTo(Order::class); }

    public function user() { return $this->belongsTo(User::class); }

    public function invoices() { return $this->hasMany(Invoice::class); }

    public function openInvoice(): ?Invoice
    {
        return $this->invoices()->where('status', 'unpaid')->latest('id')->first();
    }

    public function daysLeft(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->renews_at, false);
    }

    /** active | soon | expired */
    public function state(): string
    {
        $d = $this->daysLeft();

        return $d < 0 ? 'expired' : ($d <= 30 ? 'soon' : 'active');
    }

    /** Issue a renewal bill (once while one is open). The client pays it from the My LLC page or Invoices. */
    public function sendRenewalBill(?int $adminId = null): ?Invoice
    {
        if ($this->openInvoice() || ! (float) $this->renewal_price) {
            return null;
        }
        $price = (float) $this->renewal_price;
        $inv = Invoice::create([
            'invoice_no' => 'INV-'.now()->format('ymd').'-'.strtoupper(\Illuminate\Support\Str::random(4)),
            'user_id' => $this->user_id, 'created_by' => $adminId, 'llc_service_id' => $this->id,
            'total' => $price, 'due_at' => $this->renews_at,
            'note' => 'For '.$this->order->companyName().' - yearly renewal: Registered Agent'.($this->order->llcServices()->where('type', 'business_address')->exists() ? ' + Business Address' : '').'. Valid until '.$this->renews_at->copy()->addYear()->format('M d, Y').'.',
        ]);
        $inv->items()->create(['title' => $this->order->companyName().': Registered Agent renewal (1 year)'.($this->order->llcServices()->where('type', 'business_address')->exists() ? ' with Business Address' : ''), 'price' => $price, 'qty' => 1, 'kind' => 'service']);
        app(\App\Services\NotificationService::class)->notify($this->user, 'invoice', 'Renewal bill '.$inv->invoice_no, $this->order->companyName().' - Registered Agent renewal is due on '.$this->renews_at->format('M d, Y').'. Amount: '.\App\Support\Money::format($price).'. Pay it from your wallet to renew.', '/invoices/'.$inv->id);

        return $inv;
    }
}
