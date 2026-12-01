<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;

/**
 * Holds the tenant (workspace) of the current request or job.
 * Single-database tenancy: every tenant table has tenant_id and is scoped by BelongsToTenant.
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function has(): bool
    {
        return $this->tenant !== null;
    }

    /** Run a callback inside another tenant's context (jobs, exports, admin tools). */
    public function run(?Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;
        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
