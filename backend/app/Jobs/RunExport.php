<?php

namespace App\Jobs;

use App\Models\Export;
use App\Services\Backup\ExportService;
use App\Services\Notify\Notifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunExport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public function __construct(public int $exportId) {}

    public function handle(ExportService $service, Notifier $notifier): void
    {
        $export = Export::findOrFail($this->exportId);
        $export = $export->kind === 'system_backup' ? $service->runSystem($export) : $service->run($export);
        $user = $export->requester ?? $export->tenant?->owner;
        if ($user && $export->status === 'ready') {
            $notifier->toUser($user, 'export.ready', $export->kind === 'contract_end' ? 'قرارداد به پایان رسید؛ خروجی کامل پروژه‌ها آماده است' : 'فایل پشتیبان آماده‌ی دریافت است',
                route('exports.download', $export->download_token), ['export_id' => $export->id], $export->kind === 'contract_end' ? ['in_app', 'sms'] : ['in_app']);
        }
    }
}
