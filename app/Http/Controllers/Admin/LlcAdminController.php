<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComplianceItem;
use App\Models\Consultation;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\Request;

/** Admin: consultation requests + compliance reminders. */
class LlcAdminController extends Controller
{
    public function consultations()
    {
        return view('admin.consultations', ['rows' => Consultation::latest()->paginate(25)]);
    }

    public function consultationUpdate(Request $r, Consultation $consultation)
    {
        $d = $r->validate(['status' => 'required|in:new,scheduled,done,cancelled', 'admin_note' => 'nullable|max:500']);
        $consultation->update($d);

        return back()->with('status', 'Saved.');
    }

    public function compliance()
    {
        return view('admin.compliance', [
            'items' => ComplianceItem::with(['user', 'order.responses', 'order.items'])->orderByRaw("status = 'done'")->orderBy('due_date')->paginate(30),
            'types' => ComplianceItem::TYPES,
        ]);
    }

    public function complianceStore(Request $r)
    {
        $d = $r->validate(['order_no' => 'required|max:40', 'type' => 'required|in:'.implode(',', array_keys(ComplianceItem::TYPES)), 'title' => 'required|max:190', 'due_date' => 'required|date', 'notes' => 'nullable|max:500']);
        $order = Order::where('order_no', trim($d['order_no']))->first();
        if (! $order) {
            return back()->withInput()->withErrors(['order_no' => 'No order with this number.']);
        }
        ComplianceItem::create(['user_id' => $order->user_id, 'order_id' => $order->id] + collect($d)->only(['type', 'title', 'due_date', 'notes'])->all());

        return back()->with('status', 'Reminder added. The client will be notified before the due date.');
    }

    /** Send several reminders to one client at once, with ONE bill (for the lines that have a price) and ONE notification. */
    public function complianceBulk(Request $r, NotificationService $n)
    {
        $d = $r->validate([
            'order_no' => 'required|max:40', 'message' => 'nullable|max:500',
            'lines' => 'required|array|min:1|max:15',
            'lines.*.type' => 'required|in:'.implode(',', array_keys(ComplianceItem::TYPES)),
            'lines.*.title' => 'required|max:190',
            'lines.*.due_date' => 'required|date',
            'lines.*.price' => 'nullable|numeric|min:0|max:100000',
            'lines.*.allow_pay' => 'nullable|boolean', 'lines.*.allow_mark' => 'nullable|boolean', 'lines.*.review' => 'nullable|boolean',
        ]);
        $order = Order::with(['llcServices', 'responses', 'items'])->where('order_no', trim($d['order_no']))->first();
        if (! $order) {
            return back()->withInput()->withErrors(['order_no' => 'No order with this number.']);
        }
        foreach ($d['lines'] as $l) {
            if (! empty($l['allow_pay']) && ! ((float) ($l['price'] ?? 0) > 0)) {
                return back()->withInput()->withErrors(['lines' => 'Items where the client can pay need a price.']);
            }
        }
        $user = $order->user;
        $items = [];
        foreach ($d['lines'] as $l) {
            $items[] = ComplianceItem::create(['user_id' => $order->user_id, 'order_id' => $order->id, 'type' => $l['type'], 'title' => $l['title'], 'due_date' => $l['due_date'], 'allow_pay' => ! empty($l['allow_pay']), 'allow_mark' => ! empty($l['allow_mark']), 'review' => ! empty($l['review']), 'price' => ((float) ($l['price'] ?? 0)) > 0 ? $l['price'] : null, 'notes' => $d['message'] ?? null]);
        }

        $invoice = null;
        $priced = collect($items)->filter(fn ($i) => $i->allow_pay && (float) $i->price > 0);
        if ($priced->isNotEmpty()) {
            $ra = $order->llcServices->firstWhere('type', 'registered_agent');
            $renewsAgent = $priced->contains(fn ($i) => in_array($i->type, ['registered_agent', 'business_address'], true));
            $invoice = \App\Models\Invoice::create([
                'invoice_no' => 'INV-'.now()->format('ymd').'-'.strtoupper(\Illuminate\Support\Str::random(4)),
                'user_id' => $user->id, 'created_by' => $r->user()->id, 'llc_service_id' => $renewsAgent ? $ra?->id : null,
                'total' => $priced->sum(fn ($i) => (float) $i->price), 'due_at' => $priced->min('due_date'),
                'note' => 'For '.$order->companyName().(! empty($d['message']) ? ' - '.$d['message'] : ''),
            ]);
            foreach ($priced as $i) {
                $invoice->items()->create(['title' => $order->companyName().': '.$i->title, 'price' => $i->price, 'qty' => 1, 'kind' => 'service']);
                $i->update(['invoice_id' => $invoice->id]);
            }
        }

        $list = $order->companyName().': '.collect($items)->map(fn ($i) => $i->title.' (due '.$i->due_date->format('M d, Y').')')->implode('; ');
        $n->notify($user, $invoice ? 'invoice' : 'compliance', $invoice ? 'Renewals and bill '.$invoice->invoice_no : 'New compliance reminders',
            $list.($invoice ? '. Amount due: '.\App\Support\Money::format($invoice->total).'. Open the bill to pay from your wallet.' : '. See your Compliance page.'),
            $invoice ? '/invoices/'.$invoice->id : '/compliance');

        return back()->with('status', count($items).' reminder(s) sent to '.$user->email.($invoice ? ' with one bill ('.$invoice->invoice_no.').' : '.'));
    }

    /** Set what the client can do on ONE existing item (Pay / Mark done / Processing) and, if Pay is on, send the bill. */
    public function complianceBill(Request $r, ComplianceItem $item, NotificationService $n)
    {
        $d = $r->validate(['price' => 'nullable|numeric|min:0|max:100000']);
        $pay = $r->boolean('allow_pay');
        $price = (float) ($d['price'] ?? 0);
        if ($pay && $price <= 0) {
            return back()->withErrors(['price' => 'Enter the price when the client can pay.']);
        }
        if ($item->invoice && $item->invoice->status === 'paid') {
            return back()->withErrors(['price' => 'This item was already paid.']);
        }
        $item->update(['allow_pay' => $pay, 'allow_mark' => $r->boolean('allow_mark'), 'review' => $r->boolean('review'), 'price' => $pay ? $price : null]);

        if ($pay) {
            $order = $item->order;
            $agent = in_array($item->type, ['registered_agent', 'business_address'], true);
            $svc = $agent ? $order?->llcServices()->where('type', 'registered_agent')->first() : null;
            $inv = $item->invoice;
            if ($inv && $inv->status === 'unpaid') {
                $inv->update(['total' => $price]);
                $inv->items()->update(['price' => $price]);
            } else {
                $inv = \App\Models\Invoice::create([
                    'invoice_no' => 'INV-'.now()->format('ymd').'-'.strtoupper(\Illuminate\Support\Str::random(4)),
                    'user_id' => $item->user_id, 'created_by' => $r->user()->id, 'llc_service_id' => $svc?->id,
                    'total' => $price, 'due_at' => $item->due_date, 'note' => 'For '.($order?->companyName() ?? 'your LLC'),
                ]);
                $inv->items()->create(['title' => ($order?->companyName() ?? 'Your LLC').': '.$item->title, 'price' => $price, 'qty' => 1, 'kind' => 'service']);
                $item->update(['invoice_id' => $inv->id]);
                $n->notify($item->user, 'invoice', 'Bill '.$inv->invoice_no, ($order?->companyName() ?? 'Your LLC').' - '.$item->title.' (due '.$item->due_date->format('M d, Y').'). Amount: '.\App\Support\Money::format($price).'. Open Compliance to pay.', '/compliance');
            }
        }

        return back()->with('status', 'Saved. The client sees the options on the Compliance page.');
    }

    public function complianceDone(Request $r, ComplianceItem $item, NotificationService $n)
    {
        $r->validate(['file' => 'nullable|file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,zip']);
        $f = $r->file('file');
        $storedC = $f?->store('compliance-files');
        $item->update(['status' => 'done', 'completed_at' => now()] + ($f ? ['file_path' => $storedC, 'original_name' => $f->getClientOriginalName()] : []));
        $n->notify($item->user, 'compliance', 'Completed: '.$item->title, ($item->order?->companyName() ?? 'Your LLC').' - '.$item->title.' is done.'.($f ? ' The document is attached to this email and on your Compliance page.' : ''), '/compliance', attachments: $storedC ? [['path' => \Illuminate\Support\Facades\Storage::path($storedC), 'name' => $f->getClientOriginalName()]] : []);

        return back()->with('status', 'Marked as done'.($f ? ' and document sent to the client.' : '.'));
    }

    public function complianceDestroy(ComplianceItem $item)
    {
        $item->delete();

        return back()->with('status', 'Deleted.');
    }
}
