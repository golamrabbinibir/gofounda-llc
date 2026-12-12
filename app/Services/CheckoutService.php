<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;

/**
 * One checkout for every service: the buyer picks account balance, crypto or card.
 * An "intent" holds what is being bought. State fee (LLC) is always paid together with the order.
 * Card/crypto payments become a deposit that carries the intent; when it is confirmed the order is created and paid.
 */
class CheckoutService
{
    public const CATEGORIES = [
        'E-commerce / online store', 'Dropshipping', 'Amazon / marketplace seller', 'Freelancing / consulting',
        'Software / SaaS / apps', 'Digital marketing / agency', 'Content creation / YouTube', 'Education / courses',
        'Import / export / trading', 'Real estate', 'Finance / investing', 'Other',
    ];

    public function __construct(private OrderService $orders)
    {
    }

    /** Totals in cents, with the lines to show. Throws DomainException for bad coupon / state. */
    public function quote(User $user, array $intent): array
    {
        $p = Product::findOrFail($intent['product_id']);
        $qty = max(1, (int) ($intent['qty'] ?? 1));
        $plan = $p->hasPlans() && ! empty($intent['plan_id']) ? $p->plans()->whereKey($intent['plan_id'])->first() : null;
        $addons = $p->addons()->whereIn('id', $intent['addons'] ?? [])->get();
        $unit = Money::toCents($plan ? $plan->price : $p->price);
        $base = ($unit + $addons->sum(fn ($a) => Money::toCents($a->price))) * $qty + collect($intent['surcharges'] ?? [])->sum(fn ($x) => Money::toCents($x['price']));
        $off = 0;
        if (! empty($intent['coupon'])) {
            [, $off] = app(CouponService::class)->check($intent['coupon'], $user, $base, false, $p->id);
        }
        $fee = 0;
        if ($p->ask_state) {
            if (empty($intent['state']) || ! array_key_exists($intent['state'], config('llc_states', []))) {
                throw new \DomainException('Please choose the state for your LLC.');
            }
            $fee = Money::toCents((float) config('llc_states')[$intent['state']]);
        }

        return ['product' => $p, 'qty' => $qty, 'plan' => $plan, 'addons' => $addons, 'unit' => $unit, 'base' => $base, 'discount' => $off, 'fee' => $fee, 'total' => $base - $off + $fee];
    }

    /** Create the order and pay everything (package + state fee) from the wallet. */
    public function place(User $user, array $intent, string $idemKey, string $via = 'wallet', ?string $ref = null): Order
    {
        $p = Product::findOrFail($intent['product_id']);
        $order = $this->orders->checkoutWithWallet($user, $p, $intent['addons'] ?? [], $intent['form'] ?? [], $idemKey, $intent['state'] ?? null, (int) ($intent['qty'] ?? 1), $intent['coupon'] ?? null, ! empty($intent['plan_id']) ? (int) $intent['plan_id'] : null, true, $intent['surcharges'] ?? []);
        $created = $order->wasRecentlyCreated;
        $order->load('items');
        if ($order->hasStateFeeDue()) {
            $order = $this->orders->payStateFee($order, $user, true);
        }
        foreach (($intent['extra'] ?? []) as $label => $v) {
            if ($v && ! $order->responses()->where('label', $label)->exists()) {
                $order->responses()->create(['label' => $label, 'value' => $v]);
            }
        }
        if (! $order->paid_via) {
            $order->update(['paid_via' => $via, 'payment_ref' => $ref]);
        }
        if ($created && ! empty($intent['auto_renew'])) {
            $days = (int) ($order->items->first()?->plan_days ?: 30);
            $order->update(['auto_renew' => true, 'auto_renew_via' => $intent['renew_via'] ?? 'wallet', 'renews_at' => now()->addDays($days)->toDateString(), 'renew_tries' => 0]);
        }
        if ($created) {
            $this->sendReceipt($user, $order->refresh()->load('items', 'responses'));
        }

        return $order;
    }

    /** One email for everything: package, state fee, total, how it was paid, and the transaction id. */
    private function sendReceipt(User $user, Order $order): void
    {
        $lines = [];
        foreach ($order->items as $it) {
            $lines[] = '**'.$it->title_snapshot.($it->plan_label ? ' ('.$it->plan_label.')' : '').($it->qty > 1 ? ' × '.$it->qty : '').'**: '.Money::format($it->price_snapshot * $it->qty);
            foreach ($it->addons ?? [] as $a) {
                $lines[] = '+ '.$a['title'].': '.Money::format($a['price']);
            }
            if ((float) $it->state_fee > 0) {
                $lines[] = ($it->state ? $it->state.' ' : '').'state filing fee: '.Money::format($it->state_fee);
            }
        }
        if ((float) $order->discount > 0) {
            $lines[] = 'Discount: -'.Money::format($order->discount);
        }
        $lines[] = '**Total paid: '.Money::format($order->total).'**';
        $lines[] = '';
        $lines[] = 'Paid with: '.$order->paidViaLabel();
        if ($order->payment_ref) {
            $lines[] = ($order->paid_via === 'card' ? 'Stripe transaction ID: ' : 'Crypto TXID: ').$order->payment_ref;
        }
        foreach ($order->responses as $resp) {
            if ($resp->value) {
                $lines[] = $resp->label.': '.$resp->value;
            }
        }
        $date = $order->created_at->format('M d, Y');
        $lines[] = 'Date: '.$date;

        app(NotificationService::class)->notify($user, 'order', 'Order '.$order->order_no.' confirmed', 'Thank you! Your payment of '.Money::format($order->total).' was received.', '/orders/'.$order->id, template: 'order_receipt', vars: ['order_no' => $order->order_no, 'total' => Money::format($order->total), 'details' => implode("\n", $lines)]);
    }

    /** Called when a card/crypto deposit carrying an order has been confirmed and credited. */
    public function finalizeDeposit(Deposit $dep): ?Order
    {
        $intent = $dep->meta['order'] ?? null;
        if (! $intent) {
            return null;
        }
        $card = $dep->method?->driver === 'stripe';
        try {
            return $this->place($dep->user, $intent, 'dep-'.$dep->id, $card ? 'card' : 'crypto', $card ? ($dep->meta['txn'] ?? $dep->gateway_ref) : $dep->user_reference);
        } catch (\Throwable $e) {
            app(NotificationService::class)->notifyAdmins('deposit', 'Paid order needs attention', $dep->deposit_no.' was confirmed but the order could not be created: '.$e->getMessage(), '/admin/deposits');

            return null;
        }
    }
}
