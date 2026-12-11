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

    public function done(Request $r, ComplianceItem $item, \App\Services\NotificationService $n)
    {
        abort_unless($item->user_id === $r->user()->id && $item->status === 'upcoming' && $item->allow_mark, 404);
        if ($item->review) {
            $item->update(['status' => 'processing', 'submitted_at' => now()]);
            $n->notifyAdmins('compliance', 'Client marked done: '.$item->title, $r->user()->name.' says "'.$item->title.'" ('.($item->order?->companyName() ?? '-').') is paid. Please confirm and complete it.', '/admin/compliance');

            return back()->with('status', 'Thanks! We are checking this and will confirm shortly.');
        }
        $item->update(['status' => 'done', 'completed_at' => now()]);

        return back()->with('status', 'Marked as done.');
    }

    public function file(Request $r, ComplianceItem $item)
    {
        abort_unless($item->user_id === $r->user()->id && $item->file_path, 404);

        return \Illuminate\Support\Facades\Storage::download($item->file_path, $item->original_name);
    }

    public function referrals(Request $r, ReferralService $svc)
    {
        $u = $r->user();
        $code = $svc->codeFor($u);
        $invited = User::where('referred_by', $u->id)->latest()->get(['id', 'name', 'created_at', 'referral_rewarded']);

        return view('client.referrals', ['code' => $code, 'link' => url('/ref/'.$code), 'invited' => $invited, 'bonus' => config('llc.referral_bonus'), 'welcome' => config('llc.referral_welcome')]);
    }
}
