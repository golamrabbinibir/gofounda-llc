<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Builds (once) a demo client with sample orders and delivered documents, for showing the client area. */
class DemoService
{
    public const EMAIL = 'demo@gofounda.demo';
    public const PASSWORD = 'Demo12345';

    public static function enabled(): bool
    {
        $v = env('APP_DEMO');

        return $v === null || $v === '' ? app()->isLocal() : filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    public function ensure(): User
    {
        $user = User::where('email', self::EMAIL)->first();
        if ($user) {
            return $user;
        }

        $user = new User(['name' => 'Demo Client', 'email' => self::EMAIL, 'password' => Hash::make(self::PASSWORD), 'phone' => '+1 (555) 123-4567', 'country' => 'United States']);
        $user->email_verified_at = now();
        $user->save();

        // The account always exists; sample data is best-effort so one problem never blocks the demo login.
        try {
            $wallet = app(WalletService::class);
            $wallet->walletFor($user);
            $wallet->credit($user, '250.00', 'deposit', null, null, 'demo-seed-'.$user->id, 'Demo balance');
        } catch (\Throwable $e) {
            report($e);
        }

        $pro = Product::where('slug', 'llc-pro-package')->first() ?? Product::where('type', 'llc_package')->first();
        $starter = Product::where('slug', 'llc-starter-package')->first() ?? $pro;
        if (! $pro) {
            return $user;
        }

        try {
            $this->order($user, $pro, 'completed', 'Wyoming', true, 'Sunrise Digital LLC', now()->subDays(21), [
                'Filed Articles', 'Statement of the Organizer', 'Operating Agreement', 'EIN Confirmation Letter (CP 575)', 'Banking Resolution',
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
        try {
            $this->order($user, $starter, 'in_progress', 'Delaware', false, 'Northwind Studio LLC', now()->subDays(2), []);
        } catch (\Throwable $e) {
            report($e);
        }

        return $user;
    }

    private function order(User $user, Product $p, string $status, string $state, bool $feePaid, string $company, $when, array $docs, string $paidVia = 'wallet', ?string $ref = null, bool $needsInfo = false): Order
    {
        $fee = (float) (config('llc_states')[$state] ?? 100);
        $order = Order::create([
            'order_no' => 'ORD-'.$when->format('ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $user->id,
            'subtotal' => $p->price + ($feePaid ? $fee : 0), 'discount' => 0, 'total' => $p->price + ($feePaid ? $fee : 0),
            'payment_method' => 'wallet', 'paid_via' => $paidVia, 'payment_ref' => $ref, 'status' => $status,
            'idempotency_key' => 'demo-'.Str::uuid(),
            'requires_info' => $needsInfo, 'info_submitted_at' => $needsInfo ? null : $when,
            'process_stage' => $status === 'completed' ? 7 : ($needsInfo ? 1 : 4),
            'completed_at' => $status === 'completed' ? $when->copy()->addDays(9) : null,
        ]);
        $order->forceFill(['created_at' => $when, 'updated_at' => $when])->save();

        $order->items()->create([
            'product_id' => $p->id, 'title_snapshot' => $p->title, 'type_snapshot' => $p->type,
            'price_snapshot' => $p->price, 'qty' => 1, 'state' => $state, 'state_fee' => $fee,
            'state_fee_paid_at' => $feePaid ? $when : null, 'addons' => [],
        ]);

        foreach ([
            'Preferred LLC name' => $company, 'State of formation' => $state, 'Your full legal name' => 'Demo Client',
            'Business activity (what will the company do?)' => 'Online services and consulting', 'Country of residence' => 'United States',
        ] as $label => $value) {
            $order->responses()->create(['label' => $label, 'value' => $value]);
        }

        OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => null, 'to_status' => 'pending', 'changed_by' => $user->id, 'note' => 'Order placed']);
        OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => 'pending', 'to_status' => $status, 'changed_by' => null, 'note' => $status === 'completed' ? 'Documents delivered' : 'Filing with the state']);

        foreach ($docs as $title) {
            $path = 'order-documents/demo-'.Str::slug($title).'-'.$order->id.'.pdf';
            Storage::put($path, $this->pdf($title, $company, $state));
            $order->documents()->create([
                'title' => $title, 'direction' => 'team', 'status' => 'approved', 'file_path' => $path,
                'original_name' => Str::slug($title).'.pdf', 'uploaded_at' => $when->copy()->addDays(9),
            ]);
        }

        return $order;
    }

    /** Sample LLC orders, payments and deadlines for a local demo client (once; skipped if the client already has orders). */
    public function seedClient(User $user): void
    {
        if (Order::where('user_id', $user->id)->exists()) {
            return;
        }
        $pro = Product::where('slug', 'llc-pro-package')->first() ?? Product::where('type', 'llc_package')->first();
        if (! $pro) {
            return;
        }
        $starter = Product::where('slug', 'llc-starter-package')->first() ?? $pro;
        $premium = Product::where('slug', 'llc-premium-package')->first() ?? $pro;

        try {
            // How the starting balance was paid (the team records this when it adds balance).
            \App\Models\WalletTransaction::where('user_id', $user->id)->where('type', 'admin_credit')->whereNull('paid_via')
                ->update(['paid_via' => 'Binance Pay', 'payment_ref' => 'BN-20261203-884127']);

            $done = $this->order($user, $pro, 'completed', 'Wyoming', true, 'Sunrise Digital LLC', now()->subDays(24), [
                'Filed Articles', 'Statement of the Organizer', 'Operating Agreement', 'EIN Confirmation Letter (CP 575)', 'Banking Resolution',
            ], 'card', 'pi_3QDemoSunrise8k2LmN');
            app(ComplianceService::class)->seedForOrder($done->load('items'));
            \App\Models\LlcService::updateOrCreate(['order_id' => $done->id, 'type' => 'registered_agent'], ['user_id' => $user->id, 'started_at' => now()->subDays(24)->toDateString(), 'renews_at' => now()->subDays(24)->addYear()->toDateString(), 'renewal_price' => 99]);
            \App\Models\LlcService::updateOrCreate(['order_id' => $done->id, 'type' => 'business_address'], ['user_id' => $user->id, 'details' => "Sunrise Digital LLC\n30 N Gould St, Suite 4521\nSheridan, WY 82801, USA", 'started_at' => now()->subDays(24)->toDateString(), 'renews_at' => now()->subDays(24)->addYear()->toDateString()]);
            $this->order($user, $starter, 'in_progress', 'Delaware', true, 'Northwind Studio LLC', now()->subDays(3), [], 'crypto', 'a91f3c70be5d2c84e1f6bb0d7c3a49e2f58b1d6c0a7e9f3b2d4c6e8a0b1c2d3e');
            $this->order($user, $premium, 'pending', 'Texas', true, 'Harbor Lane Ventures LLC', now()->subHours(5), [], 'wallet', null, true);
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            // A crypto payment waiting for the team to approve.
            $pm = \App\Models\PaymentMethod::where('driver', 'crypto')->orderBy('sort_order')->first();
            if ($pm) {
                \App\Models\Deposit::create([
                    'deposit_no' => 'DEP-'.now()->format('ymd').'-DEMO01', 'user_id' => $user->id, 'payment_method_id' => $pm->id,
                    'amount' => $starter->price + (float) (config('llc_states')['Wyoming'] ?? 100), 'currency' => 'USD',
                    'user_reference' => 'c47d0e19ab3f58261d9e0c7b4a5f3e8d12a6b9c04e7f1d3a5b8c2e6f9a0d4b71',
                    'meta' => ['order' => ['token' => (string) Str::uuid(), 'product_id' => $starter->id, 'title' => $starter->title, 'label' => 'Blue Harbor Consulting LLC', 'state' => 'Wyoming', 'qty' => 1, 'addons' => [], 'form' => [], 'coupon' => null, 'plan_id' => null, 'extra' => [], 'back' => url('/')]],
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** A tiny valid one-page PDF so "View PDF" really opens something. */
    private function pdf(string $title, string $company, string $state): string
    {
        $esc = fn ($s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
        $lines = [[22, 760, $title], [13, 725, $company.' - '.$state], [11, 690, 'DEMO DOCUMENT - sample file for preview only.']];
        $stream = '';
        foreach ($lines as [$sz, $y, $t]) {
            $stream .= "BT /F1 $sz Tf 60 $y Td (".$esc($t).") Tj ET\n";
        }
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $out = "%PDF-1.4\n";
        $off = [];
        foreach ($objs as $i => $o) {
            $off[] = strlen($out);
            $out .= ($i + 1)." 0 obj\n".$o."\nendobj\n";
        }
        $x = strlen($out);
        $out .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($off as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }

        return $out."trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
    }
}
