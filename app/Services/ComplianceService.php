<?php

namespace App\Services;

use App\Models\ComplianceItem;
use App\Models\Order;

class ComplianceService
{
    /** After an LLC order is completed, create the yearly reminders (once). */
    public function seedForOrder(Order $order): void
    {
        if (! $order->isLlc() || ComplianceItem::where('order_id', $order->id)->exists()) {
            return;
        }
        \App\Models\LlcService::firstOrCreate(['order_id' => $order->id, 'type' => 'registered_agent'], ['user_id' => $order->user_id, 'started_at' => now()->toDateString(), 'renews_at' => now()->addYear()->toDateString()]);
        $base = now();
        $state = $order->items->first()?->state ?? null;
        $label = $state ? ' ('.$state.')' : '';
        $rows = [
            ['registered_agent', 'Registered agent renewal'.$label, $base->copy()->addYear()->subDays(14)],
            ['annual_report', 'State annual report / yearly fee'.$label, $base->copy()->addYear()->subDays(30)],
            ['tax_filing', 'Federal tax filing check (Form 5472 / 1120 if you have a foreign owner)', $base->copy()->addYear()->startOfYear()->addMonths(3)->addDays(14)],
        ];
        foreach ($rows as [$type, $title, $due]) {
            $agent = $type === 'registered_agent';
            ComplianceItem::create(['user_id' => $order->user_id, 'order_id' => $order->id, 'type' => $type, 'title' => $title, 'due_date' => $due->toDateString(),
                'allow_pay' => $type !== 'tax_filing', 'allow_mark' => ! $agent, 'review' => $type === 'annual_report']);
        }
    }
}
