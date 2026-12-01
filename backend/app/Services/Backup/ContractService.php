<?php

namespace App\Services\Backup;

use App\Http\Controllers\Web\BackupController;
use App\Models\Export;
use App\Models\Tenant;

/**
 * Data is kept for the customer's contract term. When the contract ends the
 * workspace becomes read-only and a full export is prepared and sent to the owner.
 */
class ContractService
{
    public function sweep(): int
    {
        $n = 0;
        Tenant::whereNotNull('contract_ends_at')->whereDate('contract_ends_at', '<', today())->whereNotIn('status', ['read_only', 'archived'])->each(function (Tenant $t) use (&$n) {
            $t->update(['status' => 'read_only']);
            if (! Export::where('tenant_id', $t->id)->where('kind', 'contract_end')->exists()) {
                BackupController::dispatchExport(Export::create(['tenant_id' => $t->id, 'requested_by' => $t->owner_id, 'kind' => 'contract_end']));
            }
            $n++;
        });

        return $n;
    }
}
