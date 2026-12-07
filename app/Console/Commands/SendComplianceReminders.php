<?php

namespace App\Console\Commands;

use App\Models\ComplianceItem;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendComplianceReminders extends Command
{
    protected $signature = 'compliance:remind';

    protected $description = 'Notify clients about compliance deadlines (30, 7, 1 days and on the due date).';

    public function handle(NotificationService $notes): int
    {
        $sent = 0;
        ComplianceItem::with('user')->where('status', 'upcoming')->whereDate('due_date', '<=', now()->addDays(30))->get()->each(function (ComplianceItem $i) use ($notes, &$sent) {
            $left = $i->daysLeft();
            $step = $left <= 0 ? 0 : ($left <= 1 ? 1 : ($left <= 7 ? 7 : 30));
            if ($i->last_reminded_days !== null && $i->last_reminded_days <= $step) {
                return;
            }
            $when = $left < 0 ? 'was due '.abs($left).' day(s) ago' : ($left === 0 ? 'is due today' : 'is due in '.$left.' day(s)');
            $notes->notify($i->user, 'compliance', 'Reminder: '.$i->title, $i->title.' '.$when.' ('.$i->due_date->format('M d, Y').'). Open your Compliance page or contact us and we will help.', '/compliance');
            $i->update(['last_reminded_days' => $step]);
            $sent++;
        });
        $this->info("Reminders sent: $sent");

        return self::SUCCESS;
    }
}
