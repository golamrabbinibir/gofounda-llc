<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Illuminate\Support\Facades\Schedule::command('compliance:remind')->dailyAt('07:00');
Illuminate\Support\Facades\Schedule::command('llc:renewal-bills')->dailyAt('07:30');
Illuminate\Support\Facades\Schedule::command('esim:renew')->dailyAt('07:45');
