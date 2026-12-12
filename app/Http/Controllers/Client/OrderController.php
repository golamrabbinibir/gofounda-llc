<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDocument;
use App\Models\Product;
use App\Services\InsufficientBalanceException;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    /** Details we ask for after a custom order: key => [label, required, type] */
    public const INFO_FIELDS = [
        'full_name' => ['Full name', true, 'text'],
        'address' => ['Address', true, 'textarea'],
        'mobile' => ['Mobile number', true, 'text'],
        'country' => ['Country', true, 'text'],
        'website' => ['Website (if you have one)', false, 'text'],
        'additional' => ['Additional information', false, 'textarea'],
    ];

    /** Everything we need to form a US LLC. */
    public const INFO_FIELDS_LLC = [
        'llc_name' => ['Preferred LLC name', true, 'text'],
        'llc_alt1' => ['Alternative LLC name 1', false, 'text'],
        'llc_alt2' => ['Alternative LLC name 2', false, 'text'],
        'state' => ['State of formation', true, 'state'],
        'activity' => ['Business activity (what will the company do?)', true, 'textarea'],
        'members' => ['Members / owners: full legal name and ownership % of each', true, 'textarea'],
        'full_name' => ['Your full legal name', true, 'text'],
        'email' => ['Contact email', true, 'text'],
        'mobile' => ['Mobile number (with country code)', true, 'text'],
        'country' => ['Country of residence', true, 'text'],
        'address' => ['Residential address', true, 'textarea'],
        'mailing' => ['US mailing address (if you already have one)', false, 'textarea'],
        'website' => ['Website (if you have one)', false, 'text'],
        'additional' => ['Additional information', false, 'textarea'],
    ];

    /** Document upload slots on the details form: key => [label, required, hint]. */
    public static function docFields(Order $order): array
    {
        $item = $order->items->first();
        if ($item?->type_snapshot === 'llc_package') {
            return [
                'passport' => ['Passport (photo page)', true, 'Clear scan or photo of the passport page with your photo. PDF, JPG or PNG.'],
                'bank_statement' => ['Bank statement / proof of address', true, 'Recent bank statement or utility bill showing your name and address.'],
                'other' => ['Other supporting document (optional)', false, 'Anything else that can help us, e.g. national ID or business licence.'],
            ];
        }

        return ['supporting' => ['Supporting document (optional)', false, 'ID or any file we should see. PDF, JPG or PNG.']];
    }

    public static function infoFields(Order $order): array
    {
        $item = $order->items->first();
        if ($item?->type_snapshot !== 'llc_package') {
            $custom = $item?->product?->formFields ?? collect();
            if ($custom->isEmpty()) {
                return self::INFO_FIELDS;
            }
            $out = [];
            foreach ($custom as $f) {
                $type = $f->type === 'textarea' ? 'textarea' : ($f->type === 'select' ? 'select' : 'text');
                $out['f_'.$f->name] = [$f->label, (bool) $f->is_required, $type, $f->options ?? []];
            }

            return $out;
        }
        $fields = self::INFO_FIELDS_LLC;
        if ($item->state) {
            unset($fields['state']); // already chosen at checkout
        }

        return $fields;
    }

    /** Live coupon check used by the confirm popup (JSON). The real check runs again inside checkout. */
    public function couponCheck(Request $r, \App\Services\CouponService $coupons)
    {
        $d = $r->validate(['product_id' => 'required|integer', 'qty' => 'nullable|integer|min:1|max:20', 'code' => 'required|string|max:40', 'plan_id' => 'nullable|integer', 'addons' => 'nullable|array', 'addons.*' => 'integer']);
        $product = Product::where('is_active', true)->findOrFail($d['product_id']);
        $addons = $product->addons()->whereIn('id', $d['addons'] ?? [])->get();
        $plan = $product->hasPlans() ? $product->plans()->whereKey($d['plan_id'] ?? 0)->first() : null;
        $base = (\App\Support\Money::toCents($plan ? $plan->price : $product->price) + $addons->sum(fn ($a) => \App\Support\Money::toCents($a->price))) * (int) ($d['qty'] ?? 1);

        try {
            [$c, $off] = $coupons->check($d['code'], $r->user(), $base, false, $product->id);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

        return response()->json(['ok' => true, 'code' => $c->code, 'discount' => $off / 100, 'message' => $c->label().' applied. You save $'.number_format($off / 100, 2).'.']);
    }

    public function checkout(Request $r, Product $product, OrderService $orders)
    {
        abort_unless($product->is_active, 404);

        $rules = [
            'idempotency_key' => ['required', 'string', 'max:64'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:20'],
            'coupon' => ['nullable', 'string', 'max:40'],
            'plan_id' => ['nullable', 'integer'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['integer'],
            'state' => [$product->ask_state ? 'required' : 'nullable', 'string', 'max:40'],
        ];
        foreach ($product->orderFormFields() as $f) {
            $rule = $f->is_required ? ['required'] : ['nullable'];
            $rule[] = $f->type === 'email' ? 'email' : 'string';
            $rule[] = 'max:2000';
            $rules['form.'.$f->name] = $rule;
        }
        $data = $r->validate($rules);

        $intent = [
            'token' => (string) \Illuminate\Support\Str::uuid(), 'product_id' => $product->id, 'title' => $product->title, 'label' => null,
            'state' => $data['state'] ?? null, 'qty' => (int) ($data['qty'] ?? 1), 'addons' => $data['addons'] ?? [], 'form' => $data['form'] ?? [],
            'coupon' => ! empty($data['coupon']) ? $data['coupon'] : null, 'plan_id' => isset($data['plan_id']) ? (int) $data['plan_id'] : null,
            'extra' => [], 'back' => route('products.show', $product),
        ];
        try {
            app(\App\Services\CheckoutService::class)->quote($r->user(), $intent);
        } catch (\DomainException $e) {
            return back()->withErrors(['product' => $e->getMessage()])->withInput();
        }
        session(['pay_intent' => $intent]);

        return redirect()->route('pay');
    }

    public function index(Request $r)
    {
        return view('client.orders.index', [
            'orders' => Order::where('user_id', $r->user()->id)->with(['items', 'responses'])
                ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
                ->latest()->paginate(12)->withQueryString(),
        ]);
    }

    public function receipt(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id, 404);
        $order->load(['user', 'items.product', 'responses']);

        return view('client.orders.receipt', ['order' => $order]);
    }

    public function show(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id, 404);
        $order->load(['items', 'history.user', 'documents', 'responses', 'grants.file']);
        $updates = $order->notes()->where('is_internal', false)->with('user')->get();

        return view('client.orders.show', ['order' => $order, 'updates' => $updates]);
    }

    /** The QR image the team uploaded for this client's eSIM. */
    public function qr(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id && $order->delivery_qr && \Illuminate\Support\Facades\Storage::exists($order->delivery_qr), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::path($order->delivery_qr));
    }

    /** Turn automatic renewal of an eSIM number on or off. */
    public function autoRenew(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id, 404);
        if ($r->boolean('on')) {
            $via = in_array($r->input('via'), ['wallet', 'card'], true) ? $r->input('via') : 'wallet';
            $days = (int) ($order->items()->first()?->plan_days ?: 30);
            $order->update(['auto_renew' => true, 'auto_renew_via' => $via, 'renew_tries' => 0, 'renews_at' => $order->renews_at ?: now()->addDays($days)->toDateString()]);

            return back()->with('status', 'Auto-renew is ON.');
        }
        $order->update(['auto_renew' => false]);

        return back()->with('status', 'Auto-renew is OFF. Your number will not renew by itself.');
    }

    /** Pay the state filing fee (after ordering) from the wallet. */
    public function payStateFee(Request $r, Order $order, OrderService $svc)
    {
        abort_unless($order->user_id === $r->user()->id, 404);
        try {
            $svc->payStateFee($order, $r->user());
        } catch (InsufficientBalanceException $e) {
            return back()->withErrors(['state_fee' => 'Your wallet balance is not enough for the state fee. Contact support to add balance.']);
        } catch (\DomainException $e) {
            return back()->withErrors(['state_fee' => $e->getMessage()]);
        }

        return back()->with('status', 'State filing fee paid. We will continue with your LLC.');
    }

    public function submitInfo(Request $r, Order $order, OrderService $orders, NotificationService $n)
    {
        abort_unless($order->user_id === $r->user()->id && $order->requires_info && ! $order->info_submitted_at, 404);

        $fields = self::infoFields($order);
        $rules = [];
        foreach ($fields as $k => $def) {
            [$label, $req] = $def;
            $rules['info.'.$k] = [$req ? 'required' : 'nullable', $k === 'email' ? 'email' : 'string', 'max:2000', ...($k === 'state' ? [\Illuminate\Validation\Rule::in(array_keys(config('llc_states', [])))] : []), ...((($def[2] ?? '') === 'select' && ! empty($def[3])) ? [\Illuminate\Validation\Rule::in($def[3])] : [])];
        }
        $docs = self::docFields($order);
        foreach ($docs as $k => [$label, $req]) {
            $rules['docs.'.$k] = [$req ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'];
        }
        $d = $r->validate($rules);

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $d, $orders, $r, $fields, $docs) {
            foreach ($docs as $k => [$label]) {
                $f = $r->file('docs.'.$k);
                if ($f) {
                    $order->documents()->create([
                        'title' => $label,
                        'status' => 'uploaded',
                        'direction' => 'request',
                        'file_path' => $f->store('order-documents'),
                        'original_name' => $f->getClientOriginalName(),
                        'uploaded_at' => now(),
                    ]);
                }
            }
            foreach ($fields as $k => [$label]) {
                $order->responses()->create(['label' => $label, 'value' => $d['info'][$k] ?? null]);
            }
            $order->update(['info_submitted_at' => now()]);
            $orders->move($order, 'processing', $r->user()->id, 'Customer submitted the required details.');
        });
        $n->notifyAdmins('order_info', 'Details received for '.$order->order_no, $r->user()->name.' submitted the order details.', '/admin/orders/'.$order->id);

        return back()->with('status', 'Thank you! We received your details and started working on your order.');
    }

    /** Always-open conversation between the customer and our team. */
    public function message(Request $r, Order $order, NotificationService $n)
    {
        abort_unless($order->user_id === $r->user()->id, 404);
        $d = $r->validate(['body' => ['required', 'string', 'max:3000']]);
        $order->notes()->create(['user_id' => $r->user()->id, 'body' => $d['body'], 'is_internal' => false]);
        $n->notifyAdmins('order_message', 'New message on '.$order->order_no, $r->user()->name.': '.\Illuminate\Support\Str::limit($d['body'], 120), '/admin/orders/'.$order->id);

        return back()->with('status', 'Message sent to our team.');
    }

    public function downloadDocument(Request $r, Order $order, OrderDocument $document)
    {
        abort_unless($order->user_id === $r->user()->id && $document->order_id === $order->id && $document->file_path, 404);

        return Storage::download($document->file_path, $document->original_name);
    }

    /** Opens a delivered file in the browser (PDF / image) instead of forcing a download. */
    public function viewDocument(Request $r, Order $order, OrderDocument $document)
    {
        abort_unless($order->user_id === $r->user()->id && $document->order_id === $order->id && $document->file_path && $document->direction === 'team', 404);

        return Storage::response($document->file_path, $document->original_name, [], 'inline');
    }

    /** Documents every LLC order gets: title => word that identifies it in a delivered file's title. */
    private const LLC_DOCS = [
        'Filed Articles' => 'articles',
        'Statement of the Organizer' => 'organizer',
        'Operating Agreement' => 'operating',
        'EIN Confirmation Letter (CP 575)' => 'ein',
        'Banking Resolution' => 'banking',
    ];

    /** Completed Documents: for each LLC, what is ready (view / download) and what is still being prepared. */
    public function completedDocuments(Request $r)
    {
        $orders = Order::where('user_id', $r->user()->id)
            ->whereNotIn('status', ['cancelled', 'refunded', 'pending', 'payment_processing'])
            ->with(['items', 'responses', 'llcServices', 'documents' => fn ($q) => $q->where('direction', 'team')->whereNotNull('file_path')])
            ->latest()->get();

        $todo = OrderDocument::whereIn('order_id', $orders->pluck('id'))->where('direction', '!=', 'team')->whereIn('status', ['requested', 'rejected'])->get()->groupBy('order_id');
        $companies = [];
        foreach ($orders as $o) {
            $hasDocs = $o->documents->isNotEmpty();
            if (! $o->isLlc() && ! $hasDocs) {
                continue;
            }
            $label = fn ($l) => optional($o->responses->first(fn ($x) => strtolower($x->label) === $l))->value;
            $used = [];
            $slots = [];
            if ($o->isLlc()) {
                $isStarter = str_contains(strtolower((string) $o->items->first()->title_snapshot), 'starter');
                foreach (self::LLC_DOCS as $title => $key) {
                    if ($key === 'banking' && $isStarter) {
                        continue;
                    }
                    $doc = $o->documents->first(fn ($d) => ! in_array($d->id, $used, true) && str_contains(strtolower($d->title), $key));
                    if ($doc) {
                        $used[] = $doc->id;
                    }
                    $slots[] = ['title' => $title, 'doc' => $doc];
                }
            }
            foreach ($o->documents->whereNotIn('id', $used) as $d) {
                $slots[] = ['title' => $d->title, 'doc' => $d];
            }
            $companies[] = ['order' => $o, 'name' => $label('preferred llc name') ?: 'Your company', 'state' => $label('state of formation'), 'slots' => $slots, 'services' => $o->llcServices->keyBy('type'), 'todo' => $todo->get($o->id, collect())];
        }

        return view('client.documents', ['companies' => $companies]);
    }

    public function uploadDocument(Request $r, Order $order, OrderDocument $document, NotificationService $n)
    {
        abort_unless($order->user_id === $r->user()->id && $document->order_id === $order->id, 404);
        abort_if(in_array($document->status, ['approved'], true), 403);

        $r->validate(['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240']]);
        $f = $r->file('file');

        $document->update([
            'file_path' => $f->store('order-documents'),
            'original_name' => $f->getClientOriginalName(),
            'status' => 'uploaded',
            'uploaded_at' => now(),
        ]);
        $n->notifyAdmins('document', 'Document uploaded for '.$order->order_no, $document->title, '/admin/orders/'.$order->id);

        return back()->with('status', 'Document uploaded.');
    }
}
