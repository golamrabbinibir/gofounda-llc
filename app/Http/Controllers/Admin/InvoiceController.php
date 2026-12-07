<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Admin: send a custom invoice to a client (own names, prices, quantities; downloadable or service lines). */
class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with('user')->withCount('items')->latest('id')->paginate(20);

        return view('admin.invoices.index', ['invoices' => $invoices]);
    }

    public function create(Request $r)
    {
        $products = Product::with('files')->where('is_active', true)->where('slug', '!=', 'custom-invoice-item')->orderBy('title')->get()
            ->map(fn ($p) => [
                'id' => $p->id, 'title' => $p->title, 'price' => (float) $p->price,
                'kind' => ($p->files->isNotEmpty() || in_array($p->type, Product::FILE_TYPES, true)) ? 'download' : 'service',
                'files' => $p->files->count(),
            ])->values();

        return view('admin.invoices.create', ['products' => $products, 'email' => $r->query('email', '')]);
    }

    public function store(Request $r, NotificationService $n)
    {
        $d = $r->validate([
            'email' => 'required|email',
            'note' => 'nullable|string|max:2000',
            'due_at' => 'nullable|date',
            'lines' => 'required|array|min:1|max:30',
            'lines.*.product_id' => 'nullable|integer|exists:products,id',
            'lines.*.title' => 'required|string|max:190',
            'lines.*.qty' => 'required|integer|min:1|max:999',
            'lines.*.price' => 'required|numeric|min:0.01|max:1000000',
            'lines.*.kind' => 'required|in:service,download',
            'lines.*.file' => 'nullable|file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,zip,txt,xlsx,csv',
        ]);
        $user = User::where('email', $d['email'])->first();
        if (! $user || $user->isStaffOrAdmin()) {
            return back()->withErrors(['email' => 'No client account found with this email.'])->withInput();
        }

        $cents = 0;
        foreach ($d['lines'] as $l) {
            $cents += Money::toCents($l['price']) * (int) $l['qty'];
        }

        $invoice = Invoice::create([
            'invoice_no' => 'INV-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
            'user_id' => $user->id, 'created_by' => $r->user()->id,
            'total' => Money::fromCents($cents), 'note' => $d['note'] ?? null, 'due_at' => $d['due_at'] ?? null,
        ]);
        foreach ($d['lines'] as $i => $l) {
            $f = $r->file("lines.$i.file");
            $invoice->items()->create([
                'product_id' => $l['product_id'] ?? null, 'title' => $l['title'], 'price' => $l['price'], 'qty' => (int) $l['qty'], 'kind' => $l['kind'],
                'file_path' => ($l['kind'] === 'download' && $f) ? $f->store('invoice-files') : null,
                'original_name' => ($l['kind'] === 'download' && $f) ? $f->getClientOriginalName() : null,
            ]);
        }

        $n->notify($user, 'invoice', 'New invoice '.$invoice->invoice_no, 'Amount due: '.Money::format($invoice->total).'. Open it to pay from your wallet.', '/invoices/'.$invoice->id);

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Invoice sent to '.$user->email.'.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['user', 'items', 'order']);

        return view('admin.invoices.show', ['invoice' => $invoice]);
    }

    public function cancel(Invoice $invoice)
    {
        abort_unless($invoice->status === 'unpaid', 403);
        $invoice->update(['status' => 'cancelled']);

        return back()->with('status', 'Invoice cancelled.');
    }
}
