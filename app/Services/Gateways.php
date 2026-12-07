<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Http;

/**
 * Minimal Stripe + PayPal drivers over their REST APIs (no SDK needed).
 * Keys are stored encrypted in payment_methods.config and edited from the admin panel.
 */
class Gateways
{
    public function __construct(private DepositService $deposits)
    {
    }

    // ---------- Stripe ----------

    /** Returns the Stripe Checkout URL. */
    public function stripeCheckout(PaymentMethod $pm, Deposit $deposit): string
    {
        $res = Http::withBasicAuth($pm->cfg('secret_key', ''), '')->asForm()->post('https://api.stripe.com/v1/checkout/sessions', [
            'mode' => 'payment',
            'success_url' => ! empty($deposit->meta['order']) ? url('/pay/done').'?d='.$deposit->deposit_no : url('/wallet').'?paid=1',
            'cancel_url' => ! empty($deposit->meta['order']) ? ($deposit->meta['order']['back'] ?? url('/')) : url('/wallet').'?cancelled=1',
            'client_reference_id' => $deposit->deposit_no,
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => 'usd',
            'line_items[0][price_data][unit_amount]' => (int) round(((float) $deposit->amount) * 100),
            'line_items[0][price_data][product_data][name]' => ! empty($deposit->meta['order'])
                ? trim(($deposit->meta['order']['title'] ?? 'Order').(! empty($deposit->meta['order']['label']) ? ' - '.$deposit->meta['order']['label'] : '').(! empty($deposit->meta['order']['state']) ? ' ('.$deposit->meta['order']['state'].' state fee included)' : ''))
                : 'Wallet deposit '.$deposit->deposit_no,
            'metadata[deposit_no]' => $deposit->deposit_no,
        ]);

        if (! $res->ok()) {
            throw new \RuntimeException('Stripe error: '.($res->json('error.message') ?? $res->status()));
        }

        $deposit->update(['gateway_ref' => $res->json('id')]);

        return $res->json('url');
    }

    /** Ask Stripe directly whether this deposit's checkout session was paid (used when the customer comes back). */
    public function stripeVerify(PaymentMethod $pm, Deposit $dep): void
    {
        if (! $dep->gateway_ref || $dep->status !== 'pending') {
            return;
        }
        $res = Http::withBasicAuth($pm->cfg('secret_key', ''), '')->get('https://api.stripe.com/v1/checkout/sessions/'.$dep->gateway_ref);
        if ($res->ok() && $res->json('payment_status') === 'paid' && (int) round(((float) $dep->amount) * 100) === (int) $res->json('amount_total')) {
            $dep->update(['meta' => array_merge($dep->meta ?? [], ['txn' => $res->json('payment_intent')])]);
            $this->deposits->approve($dep->refresh(), null, 'Stripe payment confirmed');
        }
    }

    /** Verify Stripe-Signature header, then credit on checkout.session.completed. */
    public function handleStripeWebhook(PaymentMethod $pm, string $payload, ?string $sigHeader): bool
    {
        $secret = $pm->cfg('webhook_secret', '');
        if (! $secret || ! $sigHeader) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $sigHeader) as $kv) {
            [$k, $v] = array_pad(explode('=', $kv, 2), 2, '');
            $parts[$k][] = $v;
        }
        $ts = $parts['t'][0] ?? null;
        if (! $ts || abs(time() - (int) $ts) > 600) {
            return false;
        }
        $expected = hash_hmac('sha256', $ts.'.'.$payload, $secret);
        $valid = collect($parts['v1'] ?? [])->contains(fn ($s) => hash_equals($expected, $s));
        if (! $valid) {
            return false;
        }

        $event = json_decode($payload, true);
        if (($event['type'] ?? '') === 'checkout.session.completed') {
            $session = $event['data']['object'] ?? [];
            if (($session['payment_status'] ?? '') === 'paid') {
                $dep = Deposit::where('gateway_ref', $session['id'] ?? '')->first();
                if ($dep && (int) round(((float) $dep->amount) * 100) === (int) ($session['amount_total'] ?? -1)) {
                    $dep->update(['meta' => array_merge($dep->meta ?? [], ['txn' => $session['payment_intent'] ?? null])]);
                    $this->deposits->approve($dep->refresh(), null, 'Stripe payment confirmed');
                }
            }
        }

        return true;
    }

    // ---------- PayPal ----------

    private function paypalBase(PaymentMethod $pm): string
    {
        return $pm->cfg('mode', 'sandbox') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private function paypalToken(PaymentMethod $pm): string
    {
        $res = Http::withBasicAuth($pm->cfg('client_id', ''), $pm->cfg('secret', ''))->asForm()
            ->post($this->paypalBase($pm).'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        if (! $res->ok()) {
            throw new \RuntimeException('PayPal authentication failed.');
        }

        return $res->json('access_token');
    }

    /** Returns the PayPal approval URL. */
    public function paypalCreate(PaymentMethod $pm, Deposit $deposit): string
    {
        $res = Http::withToken($this->paypalToken($pm))->post($this->paypalBase($pm).'/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $deposit->deposit_no,
                'amount' => ['currency_code' => 'USD', 'value' => number_format((float) $deposit->amount, 2, '.', '')],
            ]],
            'application_context' => ['return_url' => url('/wallet/paypal/return'), 'cancel_url' => url('/wallet').'?cancelled=1'],
        ]);
        if (! $res->successful()) {
            throw new \RuntimeException('PayPal error creating order.');
        }

        $deposit->update(['gateway_ref' => $res->json('id')]);
        $link = collect($res->json('links'))->firstWhere('rel', 'approve');

        return $link['href'] ?? throw new \RuntimeException('PayPal approval link missing.');
    }

    /** Capture after the buyer approves; credit only if COMPLETED and amount matches. */
    public function paypalCapture(PaymentMethod $pm, string $orderId): ?Deposit
    {
        $dep = Deposit::where('gateway_ref', $orderId)->first();
        if (! $dep || $dep->status !== 'pending') {
            return $dep;
        }

        $res = Http::withToken($this->paypalToken($pm))->withBody('{}', 'application/json')
            ->post($this->paypalBase($pm).'/v2/checkout/orders/'.$orderId.'/capture');

        $status = $res->json('status');
        $captured = $res->json('purchase_units.0.payments.captures.0.amount.value');
        if ($status === 'COMPLETED' && $captured !== null && (int) round(((float) $captured) * 100) === (int) round(((float) $dep->amount) * 100)) {
            $this->deposits->approve($dep, null, 'PayPal payment confirmed');
        }

        return $dep->refresh();
    }
}
