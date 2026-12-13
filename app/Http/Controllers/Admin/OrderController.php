<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDocument;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    /** Staff only ever see orders assigned to them. */
    private function scope(Request $r)
    {
        return Order::query()->when($r->user()->role === 'staff', fn ($q) => $q->where('assigned_staff_id', $r->user()->id));
    }

    public function index(Request $r)
    {
        $counts = $this->scope($r)->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.orders.index', [
            'counts' => $counts,
            'orders' => $this->scope($r)->with(['user', 'staff', 'items.product', 'refund', 'history.user'])
                ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
                ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('order_no', 'like', '%'.$r->q.'%')->orWhereHas('user', fn ($u) => $u->where('email', 'like', '%'.$r->q.'%')->orWhere('name', 'like', '%'.$r->q.'%'))))
                ->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Request $r, int $id)
    {
        $order = $this->scope($r)->with(['user', 'items', 'history.user', 'documents', 'responses', 'refund', 'grants.file'])->findOrFail($id);

        return view('admin.orders.show', [
            'order' => $order,
            'notes' => $order->notes()->with('user')->get(),
            'staff' => User::whereIn('role', ['staff', 'admin', 'super_admin'])->where('status', 'active')->get(),
            'transitions' => OrderService::TRANSITIONS[$order->status] ?? [],
            'stockProduct' => $sp = app(OrderService::class)->pendingStockProduct($order),
            'stockNeeded' => $sp ? max(1, (int) $order->items->first()?->qty) : 0,
            'stockHave' => $sp ? (int) $sp->stockCount() : 0,
        ]);
    }

    public function invoice(Request $r, int $id)
    {
        $order = $this->scope($r)->with(['user', 'items.product'])->findOrFail($id);

        return view('admin.orders.invoice', ['order' => $order]);
    }

    public function status(Request $r, int $id, OrderService $svc)
    {
        $order = $this->scope($r)->findOrFail($id);
        $d = $r->validate(['status' => 'required|in:'.implode(',', array_keys(Order::STATUSES)), 'note' => 'nullable|max:255']);
        try {
            $svc->changeStatus($order, $d['status'], $r->user(), $d['note'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Status updated and client notified.');
    }

    /** LLC orders: the team moves the formation step forward; the client sees it on the progress tracker. */
    public function llcStage(Request $r, int $id, NotificationService $n)
    {
        $order = $this->scope($r)->with('items')->findOrFail($id);
        abort_unless($order->isLlc(), 404);
        abort_if(in_array($order->status, ['completed', 'cancelled', 'refunded'], true), 422);
        if ($order->hasStateFeeDue()) {
            return back()->withErrors(['status' => 'The customer has not paid the state filing fee yet.']);
        }
        $d = $r->validate(['stage' => 'required|integer|min:3|max:6', 'note' => 'nullable|max:300']);
        $order->update(['process_stage' => $d['stage']]);
        $label = Order::LLC_STAGES[(int) $d['stage']][0];
        $text = 'LLC progress: '.$label.(! empty($d['note']) ? '. '.$d['note'] : '');
        \App\Models\OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => $order->status, 'to_status' => $order->status, 'changed_by' => $r->user()->id, 'note' => $text]);
        $n->notify($order->user, 'order_update', 'Your LLC: '.$label, ($d['note'] ?? null) ?: Order::LLC_STAGES[(int) $d['stage']][1], '/orders/'.$order->id);

        return back()->with('status', 'Step updated and the client was notified.');
    }

    public function deliver(Request $r, int $id, OrderService $svc)
    {
        $order = $this->scope($r)->findOrFail($id);
        $d = $r->validate(['content' => 'required|max:20000']);
        try {
            $svc->deliver($order, $d['content'], $r->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Delivered. The order is completed and the client was notified.');
    }

    /** eSIM order: phone number + activation details + optional QR image. Saving completes the order. */
    public function deliverEsim(Request $r, int $id, OrderService $svc)
    {
        $order = $this->scope($r)->findOrFail($id);
        $d = $r->validate([
            'esim_number' => 'required|string|max:40', 'smdp' => 'nullable|string|max:200', 'code' => 'nullable|string|max:200',
            'lpa' => 'nullable|string|max:400', 'notes' => 'nullable|string|max:4000', 'qr' => 'nullable|image|max:4096',
        ]);
        $lpa = trim((string) ($d['lpa'] ?? ''));
        if ($lpa === '' && ! empty($d['smdp'])) {
            $lpa = 'LPA:1$'.trim($d['smdp']).'$'.trim((string) ($d['code'] ?? ''));
        }
        if ($lpa === '' && ! $r->hasFile('qr') && ! $order->delivery_qr) {
            return back()->withErrors(['lpa' => 'Add the activation details (SM-DP+ address and code) or upload the QR image.'])->withInput();
        }
        if ($r->hasFile('qr')) {
            $order->delivery_qr = $r->file('qr')->store('esim-qr');
        }
        $order->esim_number = $d['esim_number'];
        $order->save();
        $content = trim($lpa."\n\n".trim((string) ($d['notes'] ?? '')));
        try {
            $svc->deliver($order, $content !== '' ? $content : 'Scan the QR code to install your eSIM.', $r->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Approved. The client can now see the number, QR code and details.');
    }

    public function approveStock(Request $r, int $id, OrderService $svc)
    {
        $order = $this->scope($r)->findOrFail($id);
        try {
            $svc->approveFromStock($order, $r->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Approved. The product was delivered from stock and the client was notified.');
    }

    public function assign(Request $r, Order $order)
    {
        abort_unless($r->user()->isAdmin(), 403);
        $d = $r->validate(['staff_id' => 'nullable|exists:users,id']);
        $order->update(['assigned_staff_id' => $d['staff_id'] ?? null]);

        return back()->with('status', 'Order assigned.');
    }

    public function note(Request $r, int $id, NotificationService $n)
    {
        $order = $this->scope($r)->findOrFail($id);
        $d = $r->validate(['body' => 'required|max:3000', 'visibility' => 'required|in:internal,client']);
        $internal = $d['visibility'] === 'internal';
        $order->notes()->create(['user_id' => $r->user()->id, 'body' => $d['body'], 'is_internal' => $internal]);
        if (! $internal) {
            $n->notify($order->user, 'order_update', 'Update on order '.$order->order_no, $d['body'], '/orders/'.$order->id, template: 'order_update', vars: ['order_no' => $order->order_no, 'message' => $d['body']]);
        }

        return back()->with('status', $internal ? 'Internal note saved.' : 'Update posted to the client.');
    }

    public function requestDocument(Request $r, int $id, OrderService $svc, NotificationService $n)
    {
        $order = $this->scope($r)->findOrFail($id);
        $d = $r->validate(['title' => 'required|max:190']);
        $order->documents()->create(['title' => $d['title'], 'requested_by' => $r->user()->id]);
        if (in_array($order->status, ['processing', 'in_progress'], true)) {
            $svc->changeStatus($order, 'awaiting_documents', $r->user(), 'Document requested: '.$d['title']);
        } else {
            $n->notify($order->user, 'document', 'Document requested for '.$order->order_no, $d['title'], '/orders/'.$order->id, template: 'document_requested', vars: ['order_no' => $order->order_no, 'document' => $d['title']]);
        }

        return back()->with('status', 'Document requested from client.');
    }

    /** Team sends a file to the client (contract, certificate, EIN letter, ...). */
    public function sendDocument(Request $r, int $id, NotificationService $n)
    {
        $order = $this->scope($r)->findOrFail($id);
        $d = $r->validate(['title' => 'required|max:190', 'file' => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,zip,txt']);
        $f = $r->file('file');
        $stored = $f->store('order-documents');
        $order->documents()->create([
            'title' => $d['title'], 'requested_by' => $r->user()->id, 'direction' => 'team', 'status' => 'approved',
            'file_path' => $stored, 'original_name' => $f->getClientOriginalName(), 'uploaded_at' => now(),
        ]);
        $attach = [['path' => Storage::path($stored), 'name' => $f->getClientOriginalName()]];
        if ($r->boolean('needs_signature')) {
            $order->documents()->create(['title' => 'Signed copy: '.$d['title'], 'requested_by' => $r->user()->id]);
            $n->notify($order->user, 'document', 'Please sign: '.$d['title'], 'Download the file, sign it and upload the signed copy. Open My LLC to do it.', '/my-llc', attachments: $attach);

            return back()->with('status', 'File sent. The client was asked to sign it and upload it back.');
        }
        $n->notify($order->user, 'document', 'New file for order '.$order->order_no, $d['title'], '/orders/'.$order->id, template: 'file_delivered', vars: ['order_no' => $order->order_no, 'document' => $d['title']], attachments: $attach);

        return back()->with('status', 'File sent to the client.');
    }

    /** Virtual mailbox: the team uploads a scan of mail that arrived at the client's US address. */
    /** Registered agent + business address: set dates, address text, renewal price; optionally send the renewal bill now. */
    public function saveServices(Request $r, int $id)
    {
        $order = $this->scope($r)->findOrFail($id);
        abort_unless($order->isLlc(), 404);
        $d = $r->validate([
            'started_at' => 'required|date', 'renews_at' => 'required|date|after:started_at',
            'renewal_price' => 'nullable|numeric|min:0|max:100000', 'address' => 'nullable|string|max:1000',
            'send_bill' => 'nullable|boolean',
        ]);
        $ra = $order->llcServices()->updateOrCreate(['type' => 'registered_agent'], [
            'user_id' => $order->user_id, 'started_at' => $d['started_at'], 'renews_at' => $d['renews_at'], 'renewal_price' => $d['renewal_price'] ?? null,
        ]);
        if (trim((string) ($d['address'] ?? '')) !== '') {
            // The business address always renews together with the registered agent, so it shares its dates.
            $order->llcServices()->updateOrCreate(['type' => 'business_address'], [
                'user_id' => $order->user_id, 'details' => trim($d['address']), 'started_at' => $d['started_at'], 'renews_at' => $d['renews_at'], 'renewal_price' => null,
            ]);
        } else {
            $order->llcServices()->where('type', 'business_address')->delete();
        }
        $msg = 'Saved.';
        if ($r->boolean('send_bill')) {
            $inv = $ra->fresh()->sendRenewalBill($r->user()->id);
            $msg = $inv ? 'Saved. Renewal bill '.$inv->invoice_no.' sent to the client.' : 'Saved. No new bill sent (set a renewal price, or one is already open).';
        }

        return back()->with('status', $msg);
    }

    public function sendMail(Request $r, int $id, NotificationService $n)
    {
        $order = $this->scope($r)->findOrFail($id);
        abort_unless($order->hasMailbox(), 404);
        $d = $r->validate([
            'title' => 'required|max:190', 'sender' => 'nullable|max:190', 'note' => 'nullable|max:1000',
            'received_at' => 'nullable|date', 'file' => 'nullable|file|max:20480|mimes:pdf,jpg,jpeg,png',
        ]);
        $f = $r->file('file');
        $storedMail = $f?->store('mailbox');
        $order->mailbox()->create([
            'user_id' => $order->user_id, 'title' => $d['title'], 'sender' => $d['sender'] ?? null, 'note' => $d['note'] ?? null,
            'received_at' => ! empty($d['received_at']) ? $d['received_at'] : now(),
            'file_path' => $storedMail, 'original_name' => $f?->getClientOriginalName(),
        ]);
        $n->notify($order->user, 'document', 'New mail in your virtual mailbox', $d['title'].(! empty($d['sender']) ? ' · from '.$d['sender'] : ''), '/mailbox', attachments: $storedMail ? [['path' => Storage::path($storedMail), 'name' => $f->getClientOriginalName()]] : []);

        return back()->with('status', 'Mail added to the client mailbox.');
    }

    public function downloadMail(Request $r, int $id, \App\Models\MailboxItem $item)
    {
        $order = $this->scope($r)->findOrFail($id);
        abort_unless($item->order_id === $order->id && $item->file_path, 404);

        return Storage::download($item->file_path, $item->original_name);
    }

    public function reviewDocument(Request $r, int $id, OrderDocument $document, NotificationService $n)
    {
        $order = $this->scope($r)->findOrFail($id);
        abort_unless($document->order_id === $order->id, 404);
        $d = $r->validate(['decision' => 'required|in:approved,rejected']);
        $document->update(['status' => $d['decision']]);
        if ($d['decision'] === 'rejected') {
            $n->notify($order->user, 'document', 'Document needs to be re-uploaded', $document->title, '/orders/'.$order->id, template: 'document_rejected', vars: ['order_no' => $order->order_no, 'document' => $document->title]);
        }

        return back()->with('status', 'Document '.$d['decision'].'.');
    }

    public function downloadDocument(Request $r, int $id, OrderDocument $document)
    {
        $order = $this->scope($r)->findOrFail($id);
        abort_unless($document->order_id === $order->id && $document->file_path, 404);

        return Storage::download($document->file_path, $document->original_name);
    }

    public function refund(Request $r, Order $order, OrderService $svc)
    {
        abort_unless($r->user()->isAdmin(), 403);
        $d = $r->validate(['reason' => 'nullable|max:255']);
        try {
            $svc->refund($order, $r->user(), $d['reason'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['refund' => $e->getMessage()]);
        }

        return back()->with('status', 'Refund issued to the client wallet.');
    }
}
