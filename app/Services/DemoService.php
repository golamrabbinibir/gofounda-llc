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

    private function order(User $user, Product $p, string $status, string $state, bool $feePaid, string $company, $when, array $docs): void
    {
        $fee = (float) (config('llc_states')[$state] ?? 100);
        $order = Order::create([
            'order_no' => 'ORD-'.$when->format('ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $user->id,
            'subtotal' => $p->price, 'discount' => 0, 'total' => $p->price,
            'payment_method' => 'wallet', 'status' => $status,
            'idempotency_key' => 'demo-'.Str::uuid(),
            'requires_info' => false, 'info_submitted_at' => $when,
            'process_stage' => $status === 'completed' ? 7 : 4,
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
