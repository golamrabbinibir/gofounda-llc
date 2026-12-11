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
        $items = ComplianceItem::with(['order', 'invoice'])->where('user_id', $r->user()->id)->orderByRaw("status = 'done'")->orderBy('due_date')->get();

        return view('client.compliance', ['items' => $items]);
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
