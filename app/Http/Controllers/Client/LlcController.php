<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\MailboxItem;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** The client's LLC profile: company details, plan services, LLC documents and the virtual mailbox. */
class LlcController extends Controller
{
    public function __construct()
    {
        abort_unless(\App\Support\Site::hasLlc(), 404);
    }

    private function llcOrders(Request $r)
    {
        return Order::where('user_id', $r->user()->id)->whereNotIn('status', ['cancelled', 'refunded'])
            ->with('items')->latest()->get()->filter(fn ($o) => $o->isLlc())->values();
    }

    public function index(Request $r)
    {
        $orders = $this->llcOrders($r);
        if ($orders->count() === 1) {
            return redirect()->route('my-llc.show', $orders->first());
        }

        return view('client.llc.index', ['orders' => $orders]);
    }

    /** Premium mailbox: every piece of mail across the user's LLC / US address orders. */
    public function mailbox(Request $r)
    {
        $orders = Order::mailboxOrdersFor($r->user()->id);
        abort_if($orders->isEmpty(), 404);
        $mail = Schema::hasTable('mailbox_items') ? MailboxItem::whereIn('order_id', $orders->pluck('id'))->latest('received_at')->get() : collect();

        return view('client.llc.mailbox', ['orders' => $orders->keyBy('id'), 'mail' => $mail]);
    }

    public function show(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id && $order->isLlc(), 404);
        $order->load(['items.product', 'responses', 'documents']);
        $item = $order->items->first();
        $resp = fn (string $label) => optional($order->responses->firstWhere('label', $label))->value;

        $companyName = $resp('Preferred LLC name') ?: ($item->title_snapshot ?? 'Your LLC');
        $state = $item->state ?: $resp('State of formation');

        $done = $order->status === 'completed';
        $services = collect($item?->product?->features ?? [])->map(function ($f) use ($order, $done) {
            $yearly = (bool) preg_match('/year|annual|monthly|renew/i', $f);

            return [
                'title' => $f,
                'done' => $done,
                'note' => ! $done ? 'In progress' : ($yearly && $order->completed_at ? 'Renews '.$order->completed_at->copy()->addYear()->format('M d, Y') : 'Included'),
            ];
        })->values();

        $mbOrders = Order::mailboxOrdersFor($r->user()->id);
        $mbUnread = $mbOrders->isEmpty() || ! Schema::hasTable('mailbox_items') ? 0 : MailboxItem::whereIn('order_id', $mbOrders->pluck('id'))->whereNull('read_at')->count();
        $docs = $order->documents->where('direction', 'team')->whereNotNull('file_path')->values();

        return view('client.llc.show', compact('order', 'item', 'companyName', 'state', 'services', 'docs', 'mbOrders', 'mbUnread'));
    }

    public function mailDownload(Request $r, Order $order, MailboxItem $item)
    {
        abort_unless($order->user_id === $r->user()->id && $item->order_id === $order->id && $item->file_path, 404);
        if (! $item->read_at) {
            $item->update(['read_at' => now()]);
        }

        return Storage::download($item->file_path, $item->original_name);
    }

    public function mailRead(Request $r, Order $order, MailboxItem $item)
    {
        abort_unless($order->user_id === $r->user()->id && $item->order_id === $order->id, 404);
        $item->update(['read_at' => $item->read_at ?: now()]);

        return back();
    }
}
