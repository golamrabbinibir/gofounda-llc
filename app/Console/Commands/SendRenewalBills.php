<?php

namespace App\Console\Commands;

use App\Models\LlcService;
use Illuminate\Console\Command;

class SendRenewalBills extends Command
{
    protected $signature = 'llc:renewal-bills';

    protected $description = 'Send the yearly Registered Agent renewal bill 30 days before the renewal date.';

    public function handle(): int
    {
        $sent = 0;
        LlcService::with(['user', 'order'])->where('type', 'registered_agent')->whereNotNull('renewal_price')
            ->whereDate('renews_at', '<=', now()->addDays(30))->get()->each(function (LlcService $s) use (&$sent) {
                if ($s->sendRenewalBill()) {
                    $sent++;
                }
            });
        $this->info("Renewal bills sent: $sent");

        return self::SUCCESS;
    }
}
