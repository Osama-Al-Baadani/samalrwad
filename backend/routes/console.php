<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('cart:remind-abandoned')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('app:cleanup-expired')->everyFifteenMinutes()->withoutOverlapping();

if (config('database.connections.woocommerce.database')) {
    Schedule::command('woocommerce:clean-action-scheduler')->weekly()->withoutOverlapping();
}
