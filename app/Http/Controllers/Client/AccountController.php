<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\DownloadGrant;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AccountController extends Controller
{
    public function dashboard(Request $r, WalletService $wallet)
    {
        $u = $r->user();
        $orders = Order::where('user_id', $u->id);

        // LLC site: company cards + "what needs your attention" for the dashboard.
        $companies = collect();
        $actions = collect();
        $compliance = collect();
        if (\App\Support\Site::isLlc()) {
            $companies = Order::where('user_id', $u->id)->whereNotIn('status', ['cancelled', 'refunded'])
                ->with(['items.product', 'responses', 'documents'])->latest()->get()
                ->filter(fn ($o) => $o->isLlc())->values()
                ->map(function ($o) {
                    $it = $o->items->first();
                    $resp = fn (string $l) => optional($o->responses->firstWhere('label', $l))->value;
                    $step = $o->llcStep();
                    $paid = ! in_array($o->status, ['pending', 'payment_processing'], true);

                    return (object) [
                        'order' => $o,
                        'name' => $resp('Preferred LLC name') ?: ($it->title_snapshot ?? 'Your LLC'),
                        'plan' => $it->title_snapshot ?? 'LLC package',
                        'state' => $it?->state ?: $resp('State of formation'),
                        'step' => $step,
                        'pct' => (int) round($step >= 8 ? 100 : (max($step - 1, 0) / 7) * 100),
                        'stage' => $step >= 8 ? 'Your company is active' : (\App\Models\Order::LLC_STAGES[$step][0] ?? 'In progress'),
                        'docs' => $o->documents->where('direction', 'team')->whereNotNull('file_path')->count(),
                        'paid' => $paid,
                        'feeDue' => $o->hasStateFeeDue(),
                        'fee' => (float) ($it->state_fee ?? 0),
                        'needsInfo' => $paid && $o->requires_info && ! $o->info_submitted_at,
                    ];
                });
            foreach ($companies as $c) {
                if (! $c->paid) {
                    $actions->push(['tone' => 'amber', 'icon' => 'card', 'text' => 'Complete payment for '.$c->name, 'cta' => 'Pay now', 'url' => route('orders.show', $c->order)]);
                }
                if ($c->feeDue) {
                    $actions->push(['tone' => 'amber', 'icon' => 'dollar', 'text' => 'State filing fee due for '.$c->name.($c->fee ? ' ('.money($c->fee).')' : ''), 'cta' => 'Pay state fee', 'url' => route('orders.show', $c->order)]);
                }
                if ($c->needsInfo) {
                    $actions->push(['tone' => 'rose', 'icon' => 'doc', 'text' => 'Send your company details for '.$c->name, 'cta' => 'Add details', 'url' => route('orders.show', $c->order)]);
                }
            }
            \App\Models\Deposit::where('user_id', $u->id)->where('status', 'pending')->whereNotNull('meta')->get()->each(function ($dep) use ($actions) {
                if (! empty($dep->meta['order'])) {
                    $actions->push(['tone' => 'amber', 'icon' => 'clock', 'text' => 'Payment pending for '.($dep->meta['order']['label'] ?? $dep->meta['order']['title'] ?? 'your order').' ('.money($dep->amount).'). We are confirming it.', 'cta' => 'Wallet', 'url' => route('wallet')]);
                }
            });
            if (\Illuminate\Support\Facades\Schema::hasTable('invoices')) {
                $inv = \App\Models\Invoice::where('user_id', $u->id)->where('status', 'unpaid')->get();
                if ($inv->isNotEmpty()) {
                    $actions->push(['tone' => 'amber', 'icon' => 'orders', 'text' => $inv->count().' unpaid invoice'.($inv->count() > 1 ? 's' : '').' ('.money($inv->sum('total')).')', 'cta' => 'View & pay', 'url' => $inv->count() === 1 ? route('invoices.show', $inv->first()) : route('invoices.index')]);
                }
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('compliance_items')) {
                $compliance = \App\Models\ComplianceItem::where('user_id', $u->id)->whereNull('completed_at')->orderBy('due_date')->take(4)->get();
                $soon = $compliance->filter(fn ($c) => $c->daysLeft() <= 30);
                if ($soon->isNotEmpty()) {
                    $actions->push(['tone' => 'rose', 'icon' => 'clock', 'text' => $soon->count().' compliance deadline'.($soon->count() > 1 ? 's' : '').' coming up', 'cta' => 'Review', 'url' => route('compliance.index')]);
                }
            }
        }

        return view('client.dashboard', [
            'companies' => $companies, 'actions' => $actions, 'compliance' => $compliance,
            'balance' => $wallet->walletFor($u)->balance,
            'total' => (clone $orders)->count(),
            'pending' => (clone $orders)->whereIn('status', ['pending', 'payment_processing', 'processing', 'awaiting_documents', 'in_progress'])->count(),
            'completed' => (clone $orders)->where('status', 'completed')->count(),
            'downloads' => DownloadGrant::where('user_id', $u->id)->count(),
            'active' => (clone $orders)->whereIn('status', ['processing', 'awaiting_documents', 'in_progress'])->count(),
            'transactions' => WalletTransaction::where('user_id', $u->id)->latest('id')->take(6)->get(),
            'recent' => (clone $orders)->with('items')->latest()->take(5)->get(),
            'tickets' => \App\Models\Ticket::where('user_id', $u->id)->where('status', '!=', 'closed')->count(),
        ]);
    }

    public function notifications(Request $r)
    {
        $items = AppNotification::where('user_id', $r->user()->id)->latest('id')->paginate(20);
        AppNotification::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('client.notifications', ['items' => $items]);
    }

    public function profile(Request $r) { return view('client.profile', ['user' => $r->user()]); }

    public function updateProfile(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|max:120',
            'phone' => 'nullable|max:40',
            'country' => 'nullable|max:80',
        ]);
        $r->user()->update($d);

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $r)
    {
        $r->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $r->user()->update(['password' => $r->password]);

        return back()->with('status', 'Password changed.');
    }
}
