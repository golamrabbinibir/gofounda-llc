<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/** eSIM plan details written to match the underlying carrier's facilities (unlimited text on every plan, minutes plans with free calls to 60+ countries). */
return new class extends Migration
{
    public function up(): void
    {
        $common = ['Real US number from the state and ZIP code you choose', 'Use it abroad with international roaming (extra credit needed)', 'No contract, renew any time'];
        $rows = [
            'us-esim-unlimited-text' => ['Unlimited text on a US number. Send and receive on all panels. Calls are not included.',
                array_merge(['Unlimited text: send and receive on all panels', 'Wi-Fi texting supported', 'Text only: calls are not included'], $common)],
            'us-esim-300-minutes' => ['300 minutes for US calls and free calls to 60+ countries, plus unlimited text.',
                array_merge(['300 minutes for calls (US and 60+ countries)', 'International calls use minutes from the same 300', 'Unlimited text included', 'Wi-Fi calling and text'], $common)],
            'us-esim-unlimited-minutes' => ['Unlimited US minutes, free calls to 60+ countries, and unlimited text.',
                array_merge(['Unlimited minutes for US calls', 'Free calls to 60+ countries (up to 1,000 international minutes a month)', 'Unlimited text included', 'Wi-Fi calling and text'], $common)],
        ];
        foreach ($rows as $slug => [$short, $features]) {
            Product::where('slug', $slug)->update(['short_description' => $short, 'features' => json_encode($features)]);
        }
    }

    public function down(): void
    {
    }
};
