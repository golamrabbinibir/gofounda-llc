<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComplianceItem;
use App\Models\Consultation;
use App\Models\Order;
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
            'items' => ComplianceItem::with(['user', 'order'])->orderByRaw("status = 'done'")->orderBy('due_date')->paginate(30),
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

    public function complianceDone(ComplianceItem $item)
    {
        $item->update(['status' => 'done', 'completed_at' => now()]);

        return back()->with('status', 'Marked as done.');
    }

    public function complianceDestroy(ComplianceItem $item)
    {
        $item->delete();

        return back()->with('status', 'Deleted.');
    }
}
