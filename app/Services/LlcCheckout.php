<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;

/**
 * The order wizard: package + state fee are paid together.
 * Wallet pays instantly. Card and crypto create a deposit that carries the order details;
 * when that deposit is confirmed (Stripe, or an admin approving crypto) the order is created and paid.
 */
class LlcCheckout
{
    public const CATEGORIES = [
        'E-commerce / online store', 'Dropshipping', 'Amazon / marketplace seller', 'Freelancing / consulting',
        'Software / SaaS / apps', 'Digital marketing / agency', 'Content creation / YouTube', 'Education / courses',
        'Import / export / trading', 'Real estate', 'Finance / investing', 'Other',
    ];

    public function __construct(private OrderService $orders)
    {
    }

    /** @return array{price:int,fee:int,total:int} cents */
    public function quote(Product $p, string $state): array
    {
        $fee = Money::toCents((float) (config('llc_states', [])[$state] ?? 0));
        $price = Money::toCents($p->price);

        return ['price' => $price, 'fee' => $fee, 'total' => $price + $fee];
    }

    /** Create the order and pay it (package + state fee) from the wallet. */
    public function payFromWallet(User $user, Product $p, array $intent, string $idemKey): Order
    {
        $q = $this->quote($p, $intent['state']);
        $order = $this->orders->checkoutWithWallet($user, $p, [], [], $idemKey, $intent['state']);
        $order->load('items');
        if ($order->hasStateFeeDue()) {
            $order = $this->orders->payStateFee($order, $user);
        }
        foreach (['Preferred LLC name' => $intent['llc_name'] ?? null, 'Business category' => $intent['category'] ?? null] as $label => $v) {
            if ($v && ! $order->responses()->where('label', $label)->exists()) {
                $order->responses()->create(['label' => $label, 'value' => $v]);
            }
        }

        return $order;
    }

    /** Called when a wizard deposit has been confirmed and credited. */
    public function finalizeDeposit(Deposit $dep): ?Order
    {
        $intent = $dep->meta['llc'] ?? null;
        if (! $intent) {
            return null;
        }
        $p = Product::find($intent['product_id']);
        $user = $dep->user;
        try {
            return $this->payFromWallet($user, $p, $intent, 'dep-'.$dep->id);
        } catch (\Throwable $e) {
            app(NotificationService::class)->notifyAdmins('deposit', 'Paid LLC order needs attention', $dep->deposit_no.' was confirmed but the order could not be created: '.$e->getMessage(), '/admin/deposits');

            return null;
        }
    }
}
