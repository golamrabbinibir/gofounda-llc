<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\InsufficientBalanceException;
use App\Services\NotificationService;
use Illuminate\Console\Command;

/** Daily: renew eSIM numbers that have auto-renew ON. Balance: charged automatically. Card: client gets a one-click renew link. */
class RenewEsims extends Command
{
    protected $signature = 'esim:renew';

    protected $description = 'Auto-renew eSIM numbers (account balance) and remind card customers.';

    public function handle(CheckoutService $co, NotificationService $n): int
    {
        $done = 0;
        Order::where('auto_renew', true)->whereDate('renews_at', '<=', now()->addDay()->toDateString())->with('user', 'items', 'responses')->get()->each(function (Order $o) use ($co, $n, &$done) {
            $it = $o->items->first();
            $user = $o->user;
            $product = $it ? Product::find($it->product_id) : null;
            if (! $user || ! $product) {
                return;
            }
            $link = '/shop/esim?renew='.$o->order_no;
            if ($o->auto_renew_via === 'card') {
                if ($o->renew_tries < 3) {
                    $n->notify($user, 'order', 'Your US number renews soon', 'Your number renews on '.$o->renews_at->format('M d, Y').'. Pay by card to keep it. Open the link to renew in one step.', $link);
                    $o->increment('renew_tries');
                }

                return;
            }
            $plan = $product->plans()->where('label', $it->plan_label)->first();
            if (! $plan) {
                $o->update(['auto_renew' => false]);

                return;
            }
            $intent = [
                'token' => (string) \Illuminate\Support\Str::uuid(), 'product_id' => $product->id, 'title' => $product->title,
                'label' => $plan->label.' · ZIP '.optional($o->responses->firstWhere('label', 'ZIP code'))->value.' · '.optional($o->responses->firstWhere('label', 'State'))->value,
                'state' => null, 'qty' => 1, 'addons' => [], 'form' => [], 'coupon' => null, 'plan_id' => $plan->id,
                'extra' => array_filter(['State' => optional($o->responses->firstWhere('label', 'State'))->value, 'ZIP code' => optional($o->responses->firstWhere('label', 'ZIP code'))->value, 'Renewal of' => $o->order_no]),
                'surcharges' => \App\Support\EsimPricing::surcharges(optional($o->responses->firstWhere('label', 'State'))->value, (float) $plan->price, false),
                'auto_renew' => true, 'renew_via' => 'wallet',
            ];
            try {
                $new = $co->place($user, $intent, 'renew-'.$o->order_no.'-'.now()->format('Ymd'), 'wallet');
                $o->update(['auto_renew' => false]);
                $n->notify($user, 'order', 'Your US number was renewed', 'We renewed your number from your account balance. New order: '.$new->order_no.'. You can turn auto-renew off any time from the order page.', '/orders/'.$new->id);
                $done++;
            } catch (InsufficientBalanceException $e) {
                $o->increment('renew_tries');
                $n->notify($user, 'order', 'Auto-renew failed: not enough balance', 'We could not renew your number because your account balance is too low. Add balance or pay by card to keep your number.', $link);
                if ($o->renew_tries >= 3) {
                    $o->update(['auto_renew' => false]);
                }
            }
        });
        $this->info("Renewed: $done");

        return self::SUCCESS;
    }
}
