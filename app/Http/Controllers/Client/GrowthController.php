<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ComplianceItem;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Http\Request;

/** Client: compliance calendar + referral programme. */
class GrowthController extends Controller
{
    public function compliance(Request $r)
    {
        $items = ComplianceItem::with(['order.responses', 'order.items', 'invoice'])->where('user_id', $r->user()->id)->orderByRaw("status = 'done'")->orderBy('due_date')->get();

        return view('client.compliance', ['items' => $items]);
    }

    /** "Pay" on a deadline: opens its bill (creating it if the item has a price), or asks the team to send one. */
    public function bill(Request $r, ComplianceItem $item, \App\Services\NotificationService $n)
    {
        abort_unless($item->user_id === $r->user()->id && $item->status !== 'done', 404);
        if ($item->invoice && $item->invoice->status === 'unpaid') {
            return redirect()->route('invoices.show', $item->invoice);
        }
        $svc = $item->order ? $item->order->llcServices()->where('type', 'registered_agent')->first() : null;
        $price = (float) $item->price ?: (in_array($item->type, ['registered_agent', 'business_address'], true) ? (float) ($svc?->renewal_price) : 0.0);
        if ($price <= 0) {
            $n->notifyAdmins('compliance', 'Bill requested: '.$item->title, $r->user()->name.' wants to pay for "'.$item->title.'" - '.($item->order?->companyName() ?? '').' (order '.($item->order?->order_no ?? '-').'). Set a price and send the bill from Compliance Reminders.', '/admin/compliance');

            return back()->with('status', 'Thanks! Our team will send you the bill for this shortly.');
        }
        $inv = \App\Models\Invoice::create([
            'invoice_no' => 'INV-'.now()->format('ymd').'-'.strtoupper(\Illuminate\Support\Str::random(4)),
            'user_id' => $item->user_id, 'note' => 'For '.($item->order?->companyName() ?? 'your LLC'), 'total' => $price, 'due_at' => $item->due_date,
            'llc_service_id' => in_array($item->type, ['registered_agent', 'business_address'], true) ? $svc?->id : null,
        ]);
        $inv->items()->create(['title' => ($item->order?->companyName() ?? 'Your LLC').': '.$item->title, 'price' => $price, 'qty' => 1, 'kind' => 'service']);
        $item->update(['invoice_id' => $inv->id, 'price' => $price]);

        return redirect()->route('invoices.show', $inv);
    }

    public function done(Request $r, ComplianceItem $item)
    {
        abort_unless($item->user_id === $r->user()->id, 404);
        $item->update(['status' => 'done', 'completed_at' => now()]);

        return back()->with('status', 'Marked as done.');
    }

    public function referrals(Request $r, ReferralService $svc)
    {
        $u = $r->user();
        $code = $svc->codeFor($u);
        $invited = User::where('referred_by', $u->id)->latest()->get(['id', 'name', 'created_at', 'referral_rewarded']);

        return view('client.referrals', ['code' => $code, 'link' => url('/ref/'.$code), 'invited' => $invited, 'bonus' => config('llc.referral_bonus'), 'welcome' => config('llc.referral_welcome')]);
    }
}
