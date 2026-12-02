<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Base for feature tests: the demo workspace "noor" with the film «آخرین قاب» is seeded. */
abstract class CineTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function user(string $phone): User
    {
        return User::where('phone', $phone)->firstOrFail();
    }

    protected function tenant(): Tenant
    {
        return Tenant::where('slug', 'noor')->firstOrFail();
    }

    protected function project(): Project
    {
        return Project::withoutGlobalScopes()->where('tenant_id', $this->tenant()->id)->firstOrFail();
    }

    /** Sign in a demo user inside the noor workspace. */
    protected function as(string $phone): static
    {
        app(TenantContext::class)->set($this->tenant());

        return $this->actingAs($this->user($phone))->withSession(['tenant_id' => $this->tenant()->id]);
    }
}
