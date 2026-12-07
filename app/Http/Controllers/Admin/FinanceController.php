<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\WalletTransaction;
use App\Services\Audit;
use App\Services\DepositService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FinanceController extends Controller
{
    public function deposits(Request $r)
    {
        $by = Deposit::selectRaw('status, COUNT(*) as n, SUM(amount) as total')->groupBy('status')->get()->keyBy('status');

        return view('admin.deposits', [
            'by' => $by,
            'deposits' => Deposit::with(['user', 'method'])->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function approve(Request $r, Deposit $deposit, DepositService $svc)
    {
        $svc->approve($deposit, $r->user(), $r->input('note'));
        Audit::log('deposit.approve', 'deposit', $deposit->id);

        return back()->with('status', 'Deposit approved and wallet credited.');
    }

    public function reject(Request $r, Deposit $deposit, DepositService $svc)
    {
        $d = $r->validate(['note' => 'nullable|max:190']);
        $svc->reject($deposit, $r->user(), $d['note'] ?? null);
        Audit::log('deposit.reject', 'deposit', $deposit->id);

        return back()->with('status', 'Deposit rejected.');
    }

    public function proof(Deposit $deposit)
    {
        abort_unless($deposit->proof_file, 404);

        return Storage::download($deposit->proof_file);
    }

    private function txQuery(Request $r)
    {
        return WalletTransaction::with('user')
            ->when($r->filled('type'), fn ($q) => $q->where('type', $r->type))
            ->when($r->filled('q'), fn ($q) => $q->where('txn_id', 'like', '%'.$r->q.'%')->orWhereHas('user', fn ($u) => $u->where('email', 'like', '%'.$r->q.'%')))
            ->latest('id');
    }

    public function transactions(Request $r, WalletService $wallet)
    {
        return view('admin.transactions', [
            'tx' => $this->txQuery($r)->paginate(25)->withQueryString(),
            'mismatch' => $wallet->reconcile(),
        ]);
    }

    public function export(Request $r)
    {
        $rows = $this->txQuery($r)->limit(10000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Transaction ID', 'Date', 'Client', 'Email', 'Type', 'Direction', 'Amount', 'Balance After', 'Note']);
            foreach ($rows as $t) {
                // Prefix risky leading chars to stop spreadsheet formula injection.
                $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v;
                fputcsv($out, [$t->txn_id, $t->created_at, $safe($t->user?->name), $t->user?->email, $t->type, $t->direction, $t->amount, $t->balance_after, $safe($t->note)]);
            }
            fclose($out);
        }, 'transactions-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public const TYPES = [
        'bank' => ['Bank Transfer', 'Client sends money to a bank account'],
        'bdt' => ['Mobile Wallet', 'bKash, Nagad, Rocket and other BDT wallets'],
        'crypto' => ['Crypto', 'Binance Pay, USDT and other crypto'],
    ];

    public function methods(Request $r)
    {
        $type = $r->query('type');
        $all = PaymentMethod::withCount('deposits')->orderBy('sort_order')->orderBy('id')->get();
        $counts = $all->groupBy('driver')->map->count();
        $list = $type ? $all->where('driver', $type)->values() : $all;

        return view('admin.payment-methods', ['methods' => $list, 'counts' => $counts, 'total' => $all->count(), 'type' => $type]);
    }

    public function methodCreate(Request $r)
    {
        $type = array_key_exists((string) $r->query('type'), self::TYPES) ? $r->query('type') : 'bank';

        $m = new PaymentMethod();
        $m->driver = $type;
        $m->is_active = true;
        $m->fee_percent = 0;

        return view('admin.payment-method-form', ['method' => $m, 'types' => self::TYPES, 'isNew' => true]);
    }

    public function methodEdit(PaymentMethod $method)
    {
        return view('admin.payment-method-form', ['method' => $method, 'types' => self::TYPES, 'isNew' => false]);
    }

    private function manualRules(string $driver): array
    {
        $rules = ['name' => 'nullable|max:80', 'fee_percent' => 'nullable|numeric|min:0|max:30', 'note' => 'nullable|max:500'];
        if ($driver === 'bank') {
            $rules += ['bank_name' => 'required|max:80', 'holder' => 'required|max:80', 'account_number' => 'required|max:60', 'branch' => 'nullable|max:80', 'account_type' => 'nullable|max:30', 'routing' => 'nullable|max:30'];
        } elseif ($driver === 'crypto') {
            $rules += ['provider' => 'required|max:60', 'address' => 'required|max:200', 'network' => 'nullable|max:40'];
        } else {
            $rules += ['provider' => 'required|max:40', 'wallet_type' => 'nullable|max:30', 'number' => 'required|max:40', 'rate' => 'required|numeric|min:1|max:100000'];
        }

        return $rules;
    }

    private function saveManual(PaymentMethod $method, Request $r): PaymentMethod
    {
        $d = $r->validate($this->manualRules($method->driver));
        $fields = array_keys(array_diff_key($this->manualRules($method->driver), ['name' => 1, 'fee_percent' => 1, 'rate' => 1]));
        $cfg = [];
        foreach ($fields as $k) {
            $cfg[$k] = $d[$k] ?? null;
        }
        $name = trim((string) ($d['name'] ?? ''));
        if ($name === '') {
            $name = $method->driver === 'bank' ? 'Bank — '.$cfg['bank_name'] : $cfg['provider'];
        }
        $method->name = $name;
        $method->fee_percent = $d['fee_percent'] ?? 0;
        $method->rate = $method->driver === 'bdt' ? $d['rate'] : null;
        $method->is_active = $r->boolean('is_active');
        $method->setConfigValues($cfg);
        $method->instructions = PaymentMethod::buildInstructions($method->driver, $cfg);
        if (! $method->exists) {
            $method->code = \Illuminate\Support\Str::slug($name).'-'.strtolower(\Illuminate\Support\Str::random(4));
            $method->sort_order = ((int) PaymentMethod::max('sort_order')) + 1;
        }
        $method->save();

        return $method;
    }

    public function methodStore(Request $r)
    {
        $driver = (string) $r->input('driver');
        abort_unless(array_key_exists($driver, self::TYPES), 422);
        $method = new PaymentMethod();
        $method->driver = $driver;
        $this->saveManual($method, $r);
        Audit::log('payment_method.create', 'payment_method', $method->id, ['driver' => $driver]);

        return redirect()->route('admin.methods')->with('status', $method->name.' added.');
    }

    public function methodToggle(PaymentMethod $method)
    {
        $method->update(['is_active' => ! $method->is_active]);
        Audit::log('payment_method.toggle', 'payment_method', $method->id, ['active' => $method->is_active]);

        return back()->with('status', $method->name.($method->is_active ? ' enabled.' : ' disabled.'));
    }

    public function methodDestroy(PaymentMethod $method)
    {
        abort_unless($method->isManual(), 403);
        if ($method->deposits()->exists()) {
            return back()->withErrors(['method' => $method->name.' already has deposits, so it cannot be deleted. Disable it instead.']);
        }
        Audit::log('payment_method.delete', 'payment_method', $method->id, ['name' => $method->name]);
        $method->delete();

        return redirect()->route('admin.methods')->with('status', 'Payment account deleted.');
    }

    public function updateMethod(Request $r, PaymentMethod $method)
    {
        if ($method->isManual()) {
            $this->saveManual($method, $r);
            Audit::log('payment_method.update', 'payment_method', $method->id, ['active' => $method->is_active]);

            return redirect()->route('admin.methods')->with('status', $method->name.' saved.');
        }

        $d = $r->validate(['name' => 'required|max:80', 'instructions' => 'nullable|max:3000', 'fee_percent' => 'nullable|numeric|min:0|max:30', 'rate' => 'nullable|numeric|min:1|max:100000']);
        $method->fill($d + ['is_active' => $r->boolean('is_active')]);

        $keys = ['stripe' => ['secret_key', 'webhook_secret'], 'paypal' => ['client_id', 'secret', 'mode']][$method->driver] ?? [];
        $cfg = $method->config ?? [];
        foreach ($keys as $k) {
            // blank input keeps the stored secret
            if ($r->filled('cfg.'.$k)) {
                $cfg[$k] = $r->input('cfg.'.$k);
            }
        }
        $method->setConfigValues($cfg);
        $method->save();
        Audit::log('payment_method.update', 'payment_method', $method->id, ['active' => $method->is_active]);

        return redirect()->route('admin.methods')->with('status', $method->name.' saved.');
    }
}
