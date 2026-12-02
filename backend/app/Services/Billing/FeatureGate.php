<?php

namespace App\Services\Billing;

use App\Models\Media;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Validation\ValidationException;

/** Plan limits and module switches (spec: tiered plans). No plan configured = unlimited. */
class FeatureGate
{
    public function subscription(Tenant $tenant): ?Subscription
    {
        return app(TenantContext::class)->run($tenant, fn () => Subscription::with('plan')->where('tenant_id', $tenant->id)->latest('id')->first());
    }

    public function plan(Tenant $tenant): ?Plan
    {
        $sub = $this->subscription($tenant);

        return $sub && $sub->isUsable() ? $sub->plan : null;
    }

    public function limit(Tenant $tenant, string $key): ?int
    {
        if (! Plan::exists()) {
            return null;
        }
        $plan = $this->plan($tenant);

        return $plan ? $plan->limit($key) : 0;
    }

    public function hasModule(Tenant $tenant, string $module): bool
    {
        if (! Plan::exists()) {
            return true;
        }

        return (bool) $this->plan($tenant)?->hasModule($module);
    }

    public function assertCanCreateProject(Tenant $tenant): void
    {
        $limit = $this->limit($tenant, 'projects');
        $count = Project::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNull('deleted_at')->count();
        if ($limit !== null && $count >= $limit) {
            throw ValidationException::withMessages(['title' => $limit === 0 ? 'اشتراک فعالی ندارید. از بخش اشتراک، پلن را تمدید کنید.' : "سقف پروژه‌های پلن شما ({$limit}) پر شده است. پلن را ارتقا دهید."]);
        }
    }

    public function assertCanAddUser(Tenant $tenant): void
    {
        $limit = $this->limit($tenant, 'users');
        if ($limit !== null && $tenant->users()->count() >= $limit) {
            throw ValidationException::withMessages(['phone' => "سقف کاربران پلن شما ({$limit}) پر شده است. پلن را ارتقا دهید."]);
        }
    }

    public function assertModule(Tenant $tenant, string $module): void
    {
        abort_unless($this->hasModule($tenant, $module), 402, 'این امکان در پلن فعلی شما نیست. برای استفاده، پلن را ارتقا دهید.');
    }

    public function usage(Tenant $tenant): array
    {
        return [
            'projects' => Project::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNull('deleted_at')->count(),
            'users' => $tenant->users()->count(),
            'storage_mb' => (int) round(Media::withoutGlobalScopes()->where('tenant_id', $tenant->id)->sum('size') / 1048576),
        ];
    }
}
