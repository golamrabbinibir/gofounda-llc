<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /** @return array{0:Carbon,1:Carbon} */
    private function range(Request $r): array
    {
        $from = $r->filled('from') ? Carbon::parse($r->from)->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $r->filled('to') ? Carbon::parse($r->to)->endOfDay() : now()->endOfDay();

        return [$from, $to];
    }

    private function csv(string $name, array $head, iterable $rows)
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, $head);
            foreach ($rows as $row) {
                fputcsv($h, $row);
            }
            fclose($h);
        }, $name.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function pdf(string $title, Carbon $from, Carbon $to, array $stats, array $head, array $rows, array $right = [])
    {
        return view('admin.reports.pdf', compact('title', 'from', 'to', 'stats', 'head', 'rows', 'right'));
    }

    /* ---------------- Deposit history ---------------- */

    private function depositQuery(Request $r)
    {
        [$from, $to] = $this->range($r);

        return Deposit::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
            ->when($r->filled('method'), fn ($q) => $q->where('payment_method_id', $r->method))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('deposit_no', 'like', '%'.$r->q.'%')
                ->orWhere('user_reference', 'like', '%'.$r->q.'%')
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$r->q.'%')->orWhere('email', 'like', '%'.$r->q.'%'))));
    }

    public function deposits(Request $r)
    {
        [$from, $to] = $this->range($r);

        if ($r->query('export') === 'csv') {
            $rows = $this->depositQuery($r)->with(['user', 'method'])->latest('id')->lazy()->map(fn ($d) => [
                $d->deposit_no, $d->created_at->format('Y-m-d H:i'), $d->user?->name, $d->user?->email, $d->method?->name,
                number_format((float) $d->amount, 2, '.', ''), $d->original_amount ?? '', $d->user_reference, $d->status,
                $d->reviewed_at?->format('Y-m-d H:i'), $d->admin_note,
            ]);

            return $this->csv('deposit-report', ['Deposit no', 'Date', 'Client', 'Email', 'Method', 'Amount (USD)', 'Original amount', 'Client reference', 'Status', 'Reviewed at', 'Note'], $rows);
        }

        if ($r->query('export') === 'pdf') {
            $all = $this->depositQuery($r);
            $sm = (clone $all)->reorder()->select('status', DB::raw('COUNT(*) as n'), DB::raw('SUM(amount) as total'))->groupBy('status')->get()->keyBy('status');
            $stats = [];
            foreach (['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $k => $l) {
                $stats[] = [$l, money($sm[$k]->total ?? 0).' ('.($sm[$k]->n ?? 0).')'];
            }
            $rows = $all->with(['user', 'method'])->latest('id')->limit(3000)->get()->map(fn ($d) => [
                $d->deposit_no, $d->created_at->format('M d, Y H:i'), $d->user?->name, $d->method?->name ?? '-', $d->user_reference ?: '-', ucfirst($d->status), money($d->amount),
            ])->all();

            return $this->pdf('Deposit history report', $from, $to, $stats, ['Deposit', 'Date', 'Client', 'Method', 'Reference', 'Status', 'Amount'], $rows, [6]);
        }

        $base = $this->depositQuery($r);
        $sum = (clone $base)->reorder()->select('status', DB::raw('COUNT(*) as n'), DB::raw('SUM(amount) as total'))->groupBy('status')->get()->keyBy('status');
        $byMethod = (clone $base)->reorder()->where('status', 'approved')->select('payment_method_id', DB::raw('COUNT(*) as n'), DB::raw('SUM(amount) as total'))->groupBy('payment_method_id')->orderByDesc('total')->get();
        $methods = PaymentMethod::orderBy('name')->get();

        return view('admin.reports.deposits', [
            'rows' => (clone $base)->with(['user', 'method'])->latest('id')->paginate(25)->withQueryString(),
            'sum' => $sum, 'byMethod' => $byMethod, 'methods' => $methods->keyBy('id'), 'methodList' => $methods,
            'from' => $from, 'to' => $to,
        ]);
    }

    /* ---------------- Sales ---------------- */

    private function orderQuery(Request $r)
    {
        [$from, $to] = $this->range($r);

        return Order::query()->whereBetween('created_at', [$from, $to])
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('order_no', 'like', '%'.$r->q.'%')
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$r->q.'%')->orWhere('email', 'like', '%'.$r->q.'%'))));
    }

    public function sales(Request $r)
    {
        [$from, $to] = $this->range($r);

        if ($r->query('export') === 'csv') {
            $rows = $this->orderQuery($r)->with('user')->latest('id')->lazy()->map(fn ($o) => [
                $o->order_no, $o->created_at->format('Y-m-d H:i'), $o->user?->name, $o->user?->email, $o->statusLabel(),
                number_format((float) $o->subtotal, 2, '.', ''), number_format((float) $o->discount, 2, '.', ''), $o->coupon_code, number_format((float) $o->total, 2, '.', ''),
            ]);

            return $this->csv('sales-report', ['Order no', 'Date', 'Client', 'Email', 'Status', 'Subtotal', 'Discount', 'Coupon', 'Total'], $rows);
        }

        if ($r->query('export') === 'pdf') {
            $all = $this->orderQuery($r);
            $valid = (clone $all)->reorder()->whereNotIn('status', ['cancelled', 'refunded']);
            $stats = [
                ['Revenue', money((float) (clone $valid)->sum('total'))],
                ['Orders', (string) (clone $all)->reorder()->count()],
                ['Coupon discounts', money((float) (clone $valid)->sum('discount'))],
                ['Refunded', money((float) (clone $all)->reorder()->where('status', 'refunded')->sum('total'))],
            ];
            $rows = $all->with('user')->latest('id')->limit(3000)->get()->map(fn ($o) => [
                $o->order_no, $o->created_at->format('M d, Y H:i'), $o->user?->name, $o->statusLabel(),
                $o->discount > 0 ? '-'.money($o->discount).' '.$o->coupon_code : '-', money($o->total),
            ])->all();

            return $this->pdf('Sales report', $from, $to, $stats, ['Order', 'Date', 'Client', 'Status', 'Discount', 'Total'], $rows, [5]);
        }

        $base = $this->orderQuery($r);
        $valid = (clone $base)->reorder()->whereNotIn('status', ['cancelled', 'refunded']);
        $stats = [
            'orders' => (clone $base)->reorder()->count(),
            'revenue' => (float) (clone $valid)->sum('total'),
            'discount' => (float) (clone $valid)->sum('discount'),
            'refunded' => (float) (clone $base)->reorder()->where('status', 'refunded')->sum('total'),
        ];
        $stats['avg'] = ($n = (clone $valid)->count()) ? $stats['revenue'] / $n : 0;

        $top = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])->whereNotIn('orders.status', ['cancelled', 'refunded'])
            ->select('order_items.title_snapshot as title', DB::raw('SUM(order_items.qty) as qty'), DB::raw('SUM(order_items.price_snapshot * order_items.qty) as revenue'))
            ->groupBy('order_items.title_snapshot')->orderByDesc('revenue')->limit(6)->get();

        return view('admin.reports.sales', [
            'rows' => (clone $base)->with('user')->latest('id')->paginate(25)->withQueryString(), 'stats' => $stats, 'top' => $top,
            'statuses' => Order::STATUSES, 'from' => $from, 'to' => $to,
        ]);
    }
}
