<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Loads an ExportService archive back into the database (super admin only).
 * Rows are upserted by primary key, so restoring onto the same server repairs a
 * workspace and restoring onto a fresh server recreates it. Files go back to their disk.
 */
class RestoreService
{
    public function restore(string $zipPath, string $mediaDisk): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('فایل پشتیبان باز نشد.');
        }
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        if (($manifest['app'] ?? null) !== 'cineprogram') {
            throw new RuntimeException('این فایل خروجی سینه‌پروگرام نیست.');
        }
        $counts = [];

        DB::transaction(function () use ($zip, &$counts) {
            Schema::disableForeignKeyConstraints();
            $tenant = json_decode((string) $zip->getFromName('data/tenant.json'), true);
            if ($tenant) {
                DB::table('tenants')->updateOrInsert(['id' => $tenant['id']], collect($tenant)->only(Schema::getColumnListing('tenants'))->map(fn ($v) => is_array($v) ? json_encode($v) : $v)->all());
                if (! DB::table('users')->where('id', $tenant['owner_id'])->exists()) {
                    throw new RuntimeException('مالک این فضای کاری روی این سرور وجود ندارد؛ ابتدا کاربر را بسازید.');
                }
            }
            foreach (ExportService::TABLES as $table) {
                $json = $zip->getFromName("data/$table.json");
                if ($json === false || ! Schema::hasTable($table)) {
                    continue;
                }
                $rows = json_decode($json, true) ?: [];
                $cols = Schema::getColumnListing($table);
                foreach (array_chunk($rows, 300) as $chunk) {
                    $chunk = array_map(fn ($r) => array_intersect_key($r, array_flip($cols)), $chunk);
                    $key = in_array('id', $cols, true) ? ['id'] : array_keys($chunk[0]);
                    DB::table($table)->upsert($chunk, $key, array_values(array_diff(array_keys($chunk[0]), $key)));
                }
                $counts[$table] = count($rows);
            }
            Schema::enableForeignKeyConstraints();
        });

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, 'files/') && ! str_ends_with($name, '/')) {
                Storage::disk($mediaDisk)->put(substr($name, 6), $zip->getFromIndex($i));
            }
        }
        $zip->close();

        return $counts;
    }
}
