<?php

namespace App\Services\Backup;

use App\Models\Export;
use App\Models\Media;
use App\Models\Project;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Builds a self-contained ZIP of a workspace or a single project:
 *  - data/<table>.json   every row that belongs to it
 *  - files/...           every uploaded file
 *  - index.html          a readable summary to open in any browser
 * Used for customer self-backups, the contract-end hand-over and super-admin backups.
 * RestoreService can load the same archive back.
 */
class ExportService
{
    /** Tables with tenant_id, in an order that respects foreign keys on restore. */
    public const TABLES = [
        'projects', 'phases', 'units', 'sub_groups', 'project_roles', 'project_members', 'invitations', 'request_types',
        'locations', 'cast_members', 'scenes', 'scene_cast', 'shoot_days', 'reports', 'tickets', 'ticket_messages',
        'media', 'linkables', 'comments', 'approvals', 'approval_steps',
        'conversations', 'conversation_members', 'messages', 'boards', 'board_columns', 'sprints', 'tasks', 'task_dependencies',
        'script_versions', 'breakdown_elements', 'strips', 'daily_production_reports',
        'call_times', 'location_pings', 'call_time_reminders', 'module_records', 'budget_lines', 'expenses',
        'subscriptions', 'invoices', 'payments', 'deliveries',
    ];

    public function disk(): string
    {
        return config('cineprogram.export.disk', 'local');
    }

    public function run(Export $export): Export
    {
        $export->update(['status' => 'running', 'error' => null]);
        try {
            $tenant = Tenant::findOrFail($export->tenant_id);
            $project = $export->project_id ? Project::withoutGlobalScopes()->findOrFail($export->project_id) : null;
            $path = sprintf('exports/t%d/%s-%s.zip', $tenant->id, $project ? 'project-'.$project->id : 'workspace', now()->format('Ymd-His'));
            $tmp = tempnam(sys_get_temp_dir(), 'cpx');
            $zip = new ZipArchive;
            if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot create zip');
            }

            $counts = [];
            foreach ($this->rows($tenant, $project) as $table => $rows) {
                $zip->addFromString("data/$table.json", json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                $counts[$table] = count($rows);
            }
            $zip->addFromString('data/tenant.json', json_encode($tenant->toArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $zip->addFromString('manifest.json', json_encode([
                'app' => 'cineprogram', 'version' => 1, 'kind' => $export->kind, 'tenant_id' => $tenant->id, 'project_id' => $project?->id,
                'created_at' => now()->toIso8601String(), 'counts' => $counts,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            $media = Media::withoutGlobalScopes()->where('tenant_id', $tenant->id)->when($project, fn ($q) => $q->where('project_id', $project->id))->get();
            foreach ($media as $m) {
                $disk = Storage::disk($m->disk);
                if ($disk->exists($m->path)) {
                    $zip->addFromString('files/'.$m->path, $disk->get($m->path));
                }
            }
            $zip->addFromString('index.html', $this->summary($tenant, $project, $counts, $media->count()));
            $zip->close();

            $stream = fopen($tmp, 'r');
            Storage::disk($this->disk())->put($path, $stream);
            is_resource($stream) && fclose($stream);
            $size = filesize($tmp);
            @unlink($tmp);

            $export->update(['status' => 'ready', 'disk' => $this->disk(), 'path' => $path, 'size' => $size, 'download_token' => Str::random(48), 'expires_at' => now()->addDays(config('cineprogram.export.grace_days', 30))]);
        } catch (\Throwable $e) {
            $export->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            report($e);
        }

        return $export->fresh();
    }

    /** Super admin: logical backup of the whole platform (every table + every file). */
    public function runSystem(Export $export): Export
    {
        $export->update(['status' => 'running', 'error' => null]);
        try {
            $path = 'exports/system/cineprogram-'.now()->format('Ymd-His').'.zip';
            $tmp = tempnam(sys_get_temp_dir(), 'cps');
            $zip = new ZipArchive;
            $zip->open($tmp, ZipArchive::OVERWRITE);
            $skip = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'personal_access_tokens', 'otp_codes'];
            $counts = [];
            foreach (Schema::getTables() as $t) {
                $table = $t['name'];
                if (in_array($table, $skip, true) || str_starts_with($table, 'sqlite_')) {
                    continue;
                }
                $rows = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
                $zip->addFromString("data/$table.json", json_encode($rows, JSON_UNESCAPED_UNICODE));
                $counts[$table] = count($rows);
            }
            foreach (Media::withoutGlobalScopes()->get() as $m) {
                if (Storage::disk($m->disk)->exists($m->path)) {
                    $zip->addFromString('files/'.$m->path, Storage::disk($m->disk)->get($m->path));
                }
            }
            $zip->addFromString('manifest.json', json_encode(['app' => 'cineprogram', 'version' => 1, 'kind' => 'system_backup', 'created_at' => now()->toIso8601String(), 'counts' => $counts]));
            $zip->close();
            $stream = fopen($tmp, 'r');
            Storage::disk($this->disk())->put($path, $stream);
            is_resource($stream) && fclose($stream);
            $export->update(['status' => 'ready', 'disk' => $this->disk(), 'path' => $path, 'size' => filesize($tmp), 'download_token' => Str::random(48), 'expires_at' => now()->addDays(60)]);
            @unlink($tmp);
        } catch (\Throwable $e) {
            $export->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            report($e);
        }

        return $export->fresh();
    }

    /** @return array<string, array<int, array>> */
    public function rows(Tenant $tenant, ?Project $project): array
    {
        $out = [];
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $q = DB::table($table);
            if (Schema::hasColumn($table, 'tenant_id')) {
                $q->where('tenant_id', $tenant->id);
            } elseif ($table === 'scene_cast') {
                $q->whereIn('scene_id', DB::table('scenes')->where('tenant_id', $tenant->id)->select('id'));
            } elseif ($table === 'conversation_members') {
                $q->whereIn('conversation_id', DB::table('conversations')->where('tenant_id', $tenant->id)->select('id'));
            } elseif ($table === 'task_dependencies') {
                $q->whereIn('task_id', DB::table('tasks')->where('tenant_id', $tenant->id)->select('id'));
            } else {
                continue;
            }
            if ($project) {
                if ($table === 'projects') {
                    $q->where('id', $project->id);
                } elseif (Schema::hasColumn($table, 'project_id')) {
                    $q->where('project_id', $project->id);
                } elseif (in_array($table, ['subscriptions', 'invoices', 'payments', 'deliveries'], true)) {
                    continue;
                }
            }
            $out[$table] = $q->get()->map(fn ($r) => (array) $r)->all();
        }

        return $out;
    }

    private function summary(Tenant $tenant, ?Project $project, array $counts, int $files): string
    {
        $labels = ['projects' => 'پروژه', 'units' => 'واحد', 'project_members' => 'عضویت', 'reports' => 'گزارش', 'tickets' => 'تیکت', 'messages' => 'پیام', 'locations' => 'لوکیشن', 'scenes' => 'سکانس', 'shoot_days' => 'روز فیلمبرداری', 'call_times' => 'آفیش', 'tasks' => 'کار', 'expenses' => 'هزینه'];
        $rows = collect($labels)->map(fn ($l, $t) => '<tr><td>'.$l.'</td><td>'.($counts[$t] ?? 0).'</td></tr>')->implode('');
        $title = e($project?->title ?? $tenant->name);

        return <<<HTML
<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>خروجی سینه‌پروگرام — {$title}</title>
<style>body{font-family:Vazirmatn,Tahoma,sans-serif;background:#0c0c14;color:#ececf4;max-width:760px;margin:40px auto;padding:0 16px}td{padding:6px 12px;border-bottom:1px solid #222}h1{color:#ffb547}</style>
<h1>خروجی کامل: {$title}</h1><p>تاریخ تهیه: {$this->now()}</p><p>همه‌ی داده‌ها در پوشه‌ی data به صورت JSON و همه‌ی فایل‌ها ({$files} فایل) در پوشه‌ی files قرار دارند.</p>
<table>{$rows}</table><p>این فایل را نزد خود نگه دارید. با آن می‌توان پروژه را دوباره در سینه‌پروگرام بازیابی کرد.</p></html>
HTML;
    }

    private function now(): string
    {
        return now()->format('Y-m-d H:i');
    }
}
