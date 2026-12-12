<?php

namespace App\Services;

use App\Models\DownloadGrant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /** Allowed status transitions (state machine). */
    public const TRANSITIONS = [
        'pending' => ['payment_processing', 'processing', 'awaiting_documents', 'completed', 'cancelled'],
        'payment_processing' => ['processing', 'completed', 'cancelled'],
        'processing' => ['awaiting_documents', 'in_progress', 'completed', 'cancelled'],
        'awaiting_documents' => ['processing', 'in_progress', 'completed', 'cancelled'],
        'in_progress' => ['awaiting_documents', 'completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
        'refunded' => [],
    ];

    public function __construct(private WalletService $wallet, private NotificationService $notes)
    {
    }

    /**
     * Buy a single product with the wallet balance. Fully atomic:
     * balance check + debit + order + grants either all happen or none.
     *
     * @param array<int> $addonIds
     * @param array<string,string> $formData  field name => value
     */
    public function checkoutWithWallet(User $user, Product $product, array $addonIds, array $formData, string $idemKey, ?string $state = null, int $qty = 1, ?string $couponCode = null, ?int $planId = null, bool $quiet = false, array $surcharges = []): Order
    {
        $qty = max(1, min(20, $qty));
        $order = DB::transaction(function () use ($user, $product, $addonIds, $formData, $idemKey, $state, $qty, $couponCode, $planId, $surcharges) {
            if ($dup = Order::where('idempotency_key', $idemKey)->where('user_id', $user->id)->first()) {
                return $dup; // double-submit protection
            }

            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if (! $product->is_active) {
                throw new \DomainException('This product is not available.');
            }
            $inStock = $product->inStock();
            if (! $inStock && ! $product->allow_preorder) {
                throw new \DomainException('This product is out of stock.');
            }

            if ($qty > 1 && ($product->ask_state || $product->type === 'llc_package')) {
                throw new \DomainException('This product can only be ordered one at a time.');
            }
            $avail = $product->stockCount();
            if ($inStock && $avail !== null && $qty > $avail) {
                throw new \DomainException('Only '.$avail.' in stock right now.');
            }

            $addons = $product->addons()->whereIn('id', $addonIds)->get();
            if ($addons->filter(fn ($a) => str_starts_with($a->title, 'US residential address'))->count() > 1) {
                throw new \DomainException('Choose either the 1 year or the monthly residential address, not both.');
            }
            $stateFee = 0;
            if ($product->ask_state) {
                if (! $state || ! array_key_exists($state, config('llc_states', []))) {
                    throw new \DomainException('Please choose the state for your LLC.');
                }
                $stateFee = (int) config('llc_states')[$state];
            }
            $plan = null;
            if ($product->hasPlans()) {
                $plan = $product->plans()->whereKey($planId)->first();
                if (! $plan) {
                    throw new \DomainException('Please choose a duration / plan.');
                }
            }
            $unitPrice = $plan ? $plan->price : $product->price;
            $baseCents = (Money::toCents($unitPrice) + $addons->sum(fn ($a) => Money::toCents($a->price))) * $qty + collect($surcharges)->sum(fn ($x) => Money::toCents($x['price']));
            $subtotalCents = $baseCents; // the state filing fee is paid after the order is placed
            $coupon = null;
            $discountCents = 0;
            if ($couponCode !== null && trim($couponCode) !== '') {
                [$coupon, $discountCents] = app(CouponService::class)->check($couponCode, $user, $baseCents, true, $product->id);
            }
            $total = Money::fromCents($subtotalCents - $discountCents);

            $order = Order::create([
                'order_no' => 'ORD-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'subtotal' => Money::fromCents($subtotalCents),
                'discount' => Money::fromCents($discountCents),
                'coupon_code' => $coupon?->code,
                'total' => $total,
                'payment_method' => 'wallet',
                'status' => 'pending',
                'idempotency_key' => $idemKey,
            ]);

            if ($coupon) {
                $coupon->increment('used_count');
                \App\Models\CouponRedemption::create(['coupon_id' => $coupon->id, 'user_id' => $user->id, 'order_id' => $order->id, 'amount' => Money::fromCents($discountCents)]);
            }

            $order->items()->create([
                'product_id' => $product->id,
                'title_snapshot' => $product->title,
                'type_snapshot' => $product->type,
                'price_snapshot' => $unitPrice,
                'plan_label' => $plan?->label,
                'plan_days' => $plan?->days,
                'compare_snapshot' => \Illuminate\Support\Facades\Schema::hasColumn('order_items', 'compare_snapshot') ? $product->compare_price : null,
                'qty' => $qty,
                'state' => $product->ask_state ? $state : null,
                'state_fee' => $stateFee,
                'state_fee_paid_at' => $stateFee > 0 ? null : now(),
                'addons' => $addons->map(fn ($a) => ['title' => $a->title, 'price' => $a->price])->concat(collect($surcharges)->map(fn ($x) => ['title' => $x['title'], 'price' => $x['price']]))->all(),
            ]);

            foreach ($product->orderFormFields() as $field) {
                $order->responses()->create(['label' => $field->label, 'value' => $formData[$field->name] ?? null]);
            }

            // Debit (throws InsufficientBalanceException -> whole transaction rolls back)
            $txn = $this->wallet->debit($user, $total, 'purchase', 'order', $order->id, 'order-'.$idemKey, 'Purchase '.$order->order_no);

            $hasItems = $product->stockItems()->exists();
            if (! $hasItems && $product->stock !== null && $product->stock > 0) {
                $product->decrement('stock', min($qty, (int) $product->stock));
            }

            $this->log($order, null, 'pending', $user->id, 'Order placed');

            $claimed = collect();
            if ($product->auto_deliver && ! $product->collect_info) {
                $claimed = $product->stockItems()->whereNull('order_id')->orderBy('id')->lockForUpdate()->limit($qty)->get();
            }

            if ($claimed->count() === $qty) {
                // Ready stock: instant delivery
                foreach ($claimed as $it) {
                    $it->update(['order_id' => $order->id, 'sold_at' => now()]);
                }
                $order->update(['delivery_content' => $qty === 1
                    ? $claimed->first()->content
                    : $claimed->values()->map(fn ($it, $i) => '#'.($i + 1)."\n".$it->content)->implode("\n\n")]);
                $this->move($order, 'completed', $user->id, 'Payment received. Delivered instantly.');
            } elseif ($product->collect_info) {
                // Custom order / LLC: we need the customer's details first
                $order->update(['requires_info' => true]);
                $this->move($order, 'awaiting_documents', $user->id, 'Payment received. Waiting for your details.');
            } elseif (! $inStock || $product->auto_deliver) {
                // Pre-order: stays pending until admin uploads the product and approves
                $this->log($order, 'pending', 'pending', $user->id, 'Pre-order received. Waiting for admin to prepare and deliver your order.');
            } elseif ($product->isServiceType()) {
                $this->move($order, 'processing', $user->id, 'Payment received from wallet ('.$txn->txn_id.')');
            } else {
                $this->createGrants($order, $product);
                $this->move($order, 'completed', $user->id, 'Payment received. Delivered automatically.');
            }

            return $order;
        });

        if ($order->wasRecentlyCreated) {
            try {
                app(ReferralService::class)->rewardFirstOrder($user);
            } catch (\Throwable $e) {
            }
            if (! $quiet) {
                $this->notes->notify($user, 'order', 'Order '.$order->order_no.' confirmed', 'Thank you! Your order total was '.Money::format($order->total).'.', '/orders/'.$order->id, template: 'order_confirmed', vars: ['order_no' => $order->order_no, 'total' => Money::format($order->total)]);
            }
            $this->notes->notifyAdmins('new_order', 'New order '.$order->order_no, Money::format($order->total).' from '.$user->name, '/admin/orders/'.$order->id);
        }

        return $order;
    }

    /** Pay a custom invoice from the wallet: debit, create the order, hand over downloads, leave services in progress. */
    public function payInvoice(\App\Models\Invoice $invoice, User $user): Order
    {
        $order = DB::transaction(function () use ($invoice, $user) {
            $inv = \App\Models\Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($inv->user_id !== $user->id) {
                throw new \DomainException('This invoice does not belong to you.');
            }
            if ($inv->status !== 'unpaid') {
                throw new \DomainException('This invoice can no longer be paid.');
            }
            $inv->load('items.product.files');
            $key = 'invoice-'.$inv->id;
            $cents = Money::toCents($inv->total);

            $order = Order::create([
                'order_no' => 'ORD-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'subtotal' => Money::fromCents($cents),
                'discount' => 0,
                'total' => Money::fromCents($cents),
                'payment_method' => 'wallet',
                'status' => 'pending',
                'idempotency_key' => $key,
            ]);

            foreach ($inv->items as $it) {
                $order->items()->create([
                    'product_id' => $it->product_id ?: $this->invoicePlaceholderId(),
                    'title_snapshot' => $it->title,
                    'type_snapshot' => $it->kind === 'download' ? 'digital' : 'service',
                    'price_snapshot' => $it->price,
                    'qty' => $it->qty,
                ]);
            }

            $this->wallet->debit($user, Money::fromCents($cents), 'purchase', 'order', $order->id, $key, 'Invoice '.$inv->invoice_no);
            $this->log($order, null, 'pending', $user->id, 'Invoice '.$inv->invoice_no.' paid from wallet');

            foreach ($inv->items->where('kind', 'download') as $it) {
                if ($it->file_path) {
                    $order->documents()->create([
                        'title' => $it->title, 'requested_by' => $inv->created_by, 'direction' => 'team', 'status' => 'approved',
                        'file_path' => $it->file_path, 'original_name' => $it->original_name, 'uploaded_at' => now(),
                    ]);
                } elseif ($it->product && $it->product->files->isNotEmpty()) {
                    $this->createGrants($order, $it->product);
                }
            }

            $onlyDownloads = $inv->items->every(fn ($it) => $it->kind === 'download');
            $this->move($order, $onlyDownloads ? 'completed' : 'processing', $user->id, $onlyDownloads ? 'Invoice paid. Your files are ready to download.' : 'Invoice paid. We are working on your order.');
            $inv->update(['status' => 'paid', 'paid_at' => now(), 'order_id' => $order->id]);
            foreach (\App\Models\ComplianceItem::with('order.responses', 'order.items')->where('invoice_id', $inv->id)->get() as $ci) {
                if ($ci->review) {
                    $ci->update(['status' => 'processing', 'submitted_at' => now()]);
                    $this->notes->notifyAdmins('compliance', 'Paid, please complete: '.$ci->title, $user->name.' paid the bill for "'.$ci->title.'" ('.($ci->order?->companyName() ?? '-').'). Complete it and attach the document if any.', '/admin/compliance');
                } else {
                    $ci->update(['status' => 'done', 'completed_at' => now()]);
                }
            }
            // A paid renewal bill extends the registered agent AND the business address by one year.
            if ($inv->llc_service_id && ($svc = \App\Models\LlcService::find($inv->llc_service_id))) {
                $new = $svc->renews_at->copy()->addYear();
                \App\Models\LlcService::where('order_id', $svc->order_id)->update(['renews_at' => $new->toDateString()]);
                \App\Models\ComplianceItem::where('order_id', $svc->order_id)->where('type', 'registered_agent')->where('status', 'upcoming')->update(['due_date' => $new->copy()->subDays(14)->toDateString(), 'last_reminded_days' => null]);
            }

            return $order;
        });

        $this->notes->notify($user, 'order', 'Order '.$order->order_no.' confirmed', 'Thank you! Your invoice was paid.', '/orders/'.$order->id, template: 'order_confirmed', vars: ['order_no' => $order->order_no, 'total' => Money::format($order->total)]);
        $this->notes->notifyAdmins('new_order', 'Invoice paid: '.$order->order_no, Money::format($order->total).' from '.$user->name, '/admin/orders/'.$order->id);

        return $order;
    }

    /** Hidden catalog entry used as the product of custom invoice lines (order items need a product). */
    private function invoicePlaceholderId(): int
    {
        $p = Product::where('slug', 'custom-invoice-item')->first();
        if (! $p) {
            $p = Product::create([
                'category_id' => \App\Models\Category::query()->value('id'), 'type' => 'service', 'title' => 'Custom invoice item',
                'slug' => 'custom-invoice-item', 'price' => 0, 'is_active' => false,
            ]);
        }

        return $p->id;
    }

    /** The ready-stock / pre-order product of an order that has not been given its stock item yet. */
    public function pendingStockProduct(Order $order): ?Product
    {
        $item = $order->items()->first();
        $product = $item?->product_id ? Product::find($item->product_id) : null;
        if (! $product || ! $product->auto_deliver || \App\Models\StockItem::where('order_id', $order->id)->exists()) {
            return null;
        }

        return $product;
    }

    /** Pre-order: only after the admin has uploaded stock, give the customer their item(s) and complete the order. */
    public function approveFromStock(Order $order, User $by): Order
    {
        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['pending', 'payment_processing', 'processing'], true)) {
                throw new \DomainException('This order can no longer be approved.');
            }
            $product = $this->pendingStockProduct($locked);
            if (! $product) {
                throw new \DomainException('This order is not waiting for stock.');
            }
            $qty = max(1, (int) $locked->items()->first()->qty);
            $claimed = $product->stockItems()->whereNull('order_id')->orderBy('id')->lockForUpdate()->limit($qty)->get();
            if ($claimed->count() < $qty) {
                throw new \DomainException('Not enough stock yet. Upload '.($qty - $claimed->count()).' more item(s) to this product first, then approve.');
            }
            foreach ($claimed as $it) {
                $it->update(['order_id' => $locked->id, 'sold_at' => now()]);
            }
            $locked->update(['delivery_content' => $qty === 1
                ? $claimed->first()->content
                : $claimed->values()->map(fn ($it, $i) => '#'.($i + 1)."\n".$it->content)->implode("\n\n")]);
        });

        return $this->changeStatus($order, 'completed', $by, 'Your pre-order is approved and delivered. Open the order page to see your product.');
    }

    /** Admin uploads the delivery details for a pre-order / custom order and completes it. */
    public function deliver(Order $order, string $content, User $by): Order
    {
        if ($this->pendingStockProduct($order)) {
            throw new \DomainException('Upload the product to stock first, then use "Approve & deliver from stock".');
        }
        $order->update(['delivery_content' => $content]);

        return $this->changeStatus($order, 'completed', $by, 'Your order has been delivered. Open the order page to see your delivery details.');
    }

    public function createGrants(Order $order, Product $product): void
    {
        foreach ($product->files as $file) {
            DownloadGrant::create([
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'product_file_id' => $file->id,
                'max_downloads' => $product->download_limit,
                'expires_at' => $product->download_expiry_days ? now()->addDays($product->download_expiry_days) : null,
            ]);
        }
    }

    /** Change status through the state machine. Must be called inside or outside a transaction. */
    public function move(Order $order, string $to, ?int $by = null, ?string $note = null): Order
    {
        $from = $order->status;
        if ($from === $to) {
            return $order;
        }
        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new \DomainException("Cannot change order from {$from} to {$to}.");
        }

        $order->status = $to;
        if ($to === 'completed') {
            $order->completed_at = now();
        }
        $order->save();
        $this->log($order, $from, $to, $by, $note);
        if ($to === 'completed') {
            try {
                app(ComplianceService::class)->seedForOrder($order->loadMissing('items'));
            } catch (\Throwable $e) {
            }
        }

        return $order;
    }

    /** Customer pays the state filing fee from the wallet after placing the order. */
    public function payStateFee(Order $order, User $user, bool $quiet = false): Order
    {
        $paid = DB::transaction(function () use ($order, $user) {
            $o = Order::whereKey($order->id)->lockForUpdate()->with('items')->firstOrFail();
            if ($o->user_id !== $user->id) {
                throw new \DomainException('This order does not belong to you.');
            }
            if (in_array($o->status, ['cancelled', 'refunded'], true)) {
                throw new \DomainException('This order is closed.');
            }
            $due = $o->items->filter(fn ($it) => $it->stateFeeDue());
            if ($due->isEmpty()) {
                throw new \DomainException('There is no state fee to pay on this order.');
            }
            $cents = $due->sum(fn ($it) => Money::toCents($it->state_fee));
            $this->wallet->debit($user, Money::fromCents($cents), 'state_fee', 'order', $o->id, 'statefee-'.$o->id, 'State filing fee '.$o->order_no);
            foreach ($due as $it) {
                $it->update(['state_fee_paid_at' => now()]);
            }
            $o->update([
                'subtotal' => Money::fromCents(Money::toCents($o->subtotal) + $cents),
                'total' => Money::fromCents(Money::toCents($o->total) + $cents),
            ]);
            $this->log($o, $o->status, $o->status, $user->id, 'State filing fee paid: '.Money::format(Money::fromCents($cents)));

            return $o;
        });

        if (! $quiet) {
            $this->notes->notify($user, 'order', 'State fee paid for '.$paid->order_no, 'Thank you. We will continue with your LLC filing.', '/orders/'.$paid->id);
            $this->notes->notifyAdmins('state_fee_paid', 'State fee paid '.$paid->order_no, $user->name.' paid the state filing fee. You can start the filing.', '/admin/orders/'.$paid->id);
        }

        return $paid;
    }

    /** Admin/staff status change with client notification. */
    public function changeStatus(Order $order, string $to, User $by, ?string $note = null): Order
    {
        if (in_array($to, ['in_progress', 'completed'], true) && $order->loadMissing('items')->hasStateFeeDue()) {
            throw new \DomainException('The customer has not paid the state filing fee yet. Wait for the payment before filing.');
        }
        if ($to === 'completed' && $this->pendingStockProduct($order)) {
            throw new \DomainException('Upload the product to stock first, then use "Approve & deliver from stock".');
        }
        DB::transaction(function () use ($order, $to, $by, $note) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->move($locked, $to, $by->id, $note);
            if ($to === 'cancelled') {
                $locked->grants()->update(['is_revoked' => true]);
            }
        });

        $order->refresh();
        $this->notes->notify($order->user, 'order_status', 'Order '.$order->order_no.' is now '.$order->statusLabel(), $note, '/orders/'.$order->id, template: 'order_status', vars: ['order_no' => $order->order_no, 'status' => $order->statusLabel(), 'note' => (string) $note]);

        return $order;
    }

    /** Refund the full order total to the wallet. Cannot be done twice. */
    public function refund(Order $order, User $by, ?string $reason = null): Order
    {
        DB::transaction(function () use ($order, $by, $reason) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->payment_method !== 'wallet') {
                throw new \DomainException('Only wallet orders can be refunded automatically.');
            }
            if ($locked->status === 'refunded' || Refund::where('order_id', $locked->id)->exists()) {
                throw new \DomainException('This order is already refunded.');
            }
            if ($locked->status === 'cancelled') {
                // cancelled-after-payment is still refundable; nothing else to check
            }

            $txn = $this->wallet->credit($locked->user, $locked->total, 'refund', 'order', $locked->id, 'refund-order-'.$locked->id, 'Refund '.$locked->order_no, $by->id);

            Refund::create(['order_id' => $locked->id, 'amount' => $locked->total, 'reason' => $reason, 'processed_by' => $by->id, 'wallet_txn_id' => $txn->txn_id]);

            $from = $locked->status;
            $locked->status = 'refunded';
            $locked->save();
            $this->log($locked, $from, 'refunded', $by->id, $reason ?: 'Refunded to wallet');
            $locked->grants()->update(['is_revoked' => true]);
        });

        $order->refresh();
        $this->notes->notify($order->user, 'refund', 'Refund issued for '.$order->order_no, Money::format($order->total).' was returned to your wallet.', '/wallet', template: 'refund_issued', vars: ['order_no' => $order->order_no, 'amount' => Money::format($order->total)]);

        return $order;
    }

    private function log(Order $order, ?string $from, string $to, ?int $by, ?string $note): void
    {
        OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => $from, 'to_status' => $to, 'changed_by' => $by, 'note' => $note]);
    }
}
