<?php

namespace App\Services\Workspaces;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkspaceService
{
    public function create(User $owner, string $name, ?string $slug = null): Tenant
    {
        return DB::transaction(function () use ($owner, $name, $slug) {
            $slug = Str::slug($slug ?: $name) ?: 'studio';
            $base = $slug;
            for ($i = 2; Tenant::where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }

            $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'owner_id' => $owner->id, 'status' => 'active']);
            $tenant->users()->attach($owner->id, ['role' => 'owner']);

            // Every new workspace starts on the trial of the highlighted (or first) public plan.
            $plan = Plan::where('is_public', true)->orderByDesc('is_highlighted')->orderBy('sort')->first();
            if ($plan) {
                app(TenantContext::class)->run($tenant, fn () => Subscription::create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan->id,
                    'cycle' => 'monthly',
                    'status' => 'trial',
                    'starts_at' => now(),
                    'ends_at' => now()->addDays(max(1, $plan->trial_days ?: 14)),
                ]));
            }

            return $tenant;
        });
    }
}
