<?php

use App\Models\Export;
use App\Services\Backup\ContractService;
use App\Services\Backup\ExportService;
use App\Services\Billing\BillingService;
use App\Services\CallTimes\CallTimeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('cineprogram:subscriptions', function (BillingService $billing) {
    $r = $billing->sweep();
    $this->info("grace: {$r['graced']}, expired: {$r['expired']}");
})->purpose('Move ended subscriptions to grace, then to expired (read-only workspace).');

Artisan::command('cineprogram:contracts', function (ContractService $contracts) {
    $this->info('contracts ended: '.$contracts->sweep());
})->purpose('Make workspaces read-only at contract end and prepare their full export.');

Artisan::command('cineprogram:system-backup', function () {
    $export = Export::create(['kind' => 'system_backup']);
    app(ExportService::class)->runSystem($export);
    $this->info('system backup: '.$export->fresh()->status.' '.$export->fresh()->path);
})->purpose('Full logical backup of the platform (all workspaces and files).');

Schedule::command('cineprogram:subscriptions')->dailyAt('00:10');
Schedule::command('cineprogram:contracts')->dailyAt('00:20');
Schedule::command('cineprogram:system-backup')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('cineprogram:call-times')->everyMinute()->withoutOverlapping();
Schedule::command('model:prune')->daily();

Artisan::command('cineprogram:call-times', function (CallTimeService $service) {
    $r = $service->tick();
    $this->info("reminders: {$r['reminders']}, late: {$r['late']}");
})->purpose('Send due call-time reminders, re-sends and escalations; flag late and absent crew.');
