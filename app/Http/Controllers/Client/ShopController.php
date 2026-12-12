<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\WalletService;
use App\Support\EsimPricing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Client shop: US eSIM numbers (2 packages x 3 durations, renewable) and the business website service. */
class ShopController extends Controller
{
    private function esims()
    {
        return Product::where('is_active', true)->whereHas('category', fn ($q) => $q->where('slug', 'shop-esim'))->with('plans')->orderBy('price')->get();
    }

    public function index()
    {
        $esims = $this->esims();
        $web = Product::where('is_active', true)->whereHas('category', fn ($q) => $q->where('slug', 'shop-web'))->orderBy('price')->get();

        return view('client.shop.index', ['esims' => $esims, 'web' => $web]);
    }

    public function esim(Request $r)
    {
        $esims = $this->esims();
        $pre = ['product' => $esims->first()?->id, 'plan' => null, 'state' => '', 'zip' => '', 'renew' => null];

        // Renewal: prefill from an earlier eSIM order of this client.
        if ($r->filled('renew')) {
            $o = Order::where('user_id', $r->user()->id)->where('order_no', $r->query('renew'))->with('items', 'responses')->first();
            $it = $o?->items->first(fn ($i) => $esims->contains('id', $i->product_id));
            if ($o && $it) {
                $pre['renew'] = $o->order_no;
                $pre['product'] = $it->product_id;
                $pre['plan'] = optional($esims->firstWhere('id', $it->product_id)?->plans->firstWhere('label', $it->plan_label))->id;
                $pre['state'] = optional($o->responses->firstWhere('label', 'State'))->value ?? '';
                $pre['zip'] = optional($o->responses->firstWhere('label', 'ZIP code'))->value ?? '';
            }
        }

        $data = $esims->map(fn ($p) => [
            'id' => $p->id, 'title' => str_replace('US eSIM Number - ', '', $p->title), 'short' => $p->short_description, 'features' => $p->features ?? [],
            'plans' => $p->plans->map(fn ($pl) => ['id' => $pl->id, 'label' => $pl->label, 'price' => (float) $pl->price, 'months' => max(1, (int) round(((int) $pl->days ?: 30) / 30))])->values(),
        ])->values();

        return view('client.shop.esim', [
            'products' => $data, 'pre' => $pre, 'fee' => $pre['renew'] ? 0.0 : (float) config('esim.number_fee', 0), 'taxes' => config('esim.tax'),
            'pre2' => null, 'states' => array_keys(config('llc_states')),
            'balance' => (float) app(WalletService::class)->walletFor($r->user())->balance,
            'card' => PaymentMethod::where('is_active', true)->where('driver', 'stripe')->exists(),
        ]);
    }

    public function esimOrder(Request $r)
    {
        $esims = $this->esims();
        $d = $r->validate([
            'product_id' => ['required', 'integer'], 'plan_id' => ['required', 'integer'],
            'state' => ['required', 'string', 'in:'.implode(',', array_keys(config('llc_states')))],
            'zip' => ['required', 'regex:/^\d{5}(-\d{4})?$/'],
            'renew' => ['nullable', 'string', 'max:40'],
            'method' => ['required', 'in:wallet,card,more'],
            'auto_renew' => ['nullable', 'boolean'],
        ], ['zip.regex' => 'Enter a valid US ZIP code (5 digits, for example 90210).']);

        $p = $esims->firstWhere('id', (int) $d['product_id']);
        abort_unless($p, 404);
        $plan = $p->plans->firstWhere('id', (int) $d['plan_id']);
        if (! $plan) {
            return back()->withErrors(['plan_id' => 'Please choose how long you need it.'])->withInput();
        }
        $renewOf = null;
        if (! empty($d['renew'])) {
            $renewOf = Order::where('user_id', $r->user()->id)->where('order_no', $d['renew'])->value('order_no');
        }

        $intent = [
            'token' => (string) Str::uuid(), 'product_id' => $p->id, 'title' => $p->title, 'label' => $plan->label.' · ZIP '.$d['zip'].' · '.$d['state'],
            'state' => null, 'qty' => 1, 'addons' => [], 'form' => [], 'coupon' => null, 'plan_id' => $plan->id,
            'extra' => array_filter(['State' => $d['state'], 'ZIP code' => $d['zip'], 'Renewal of' => $renewOf]),
            'back' => route('shop.esim'),
            // Auto-renew only for account balance or card; the client can switch it off any time from the order page.
            'surcharges' => EsimPricing::surcharges($d['state'], (float) $plan->price, $renewOf === null),
            'auto_renew' => $r->boolean('auto_renew') && in_array($d['method'], ['wallet', 'card'], true),
            'renew_via' => $d['method'],
        ];
        try {
            app(CheckoutService::class)->quote($r->user(), $intent);
        } catch (\DomainException $e) {
            return back()->withErrors(['product_id' => $e->getMessage()])->withInput();
        }
        session(['pay_intent' => $intent]);

        // "Pay now": go straight to the chosen payment. "more" opens the full payment page (crypto etc.).
        if ($d['method'] === 'more') {
            return redirect()->route('pay');
        }

        $r->merge(['method' => $d['method']]);

        return app()->call([app(PayController::class), 'submit'], ['r' => $r]);
    }
}
