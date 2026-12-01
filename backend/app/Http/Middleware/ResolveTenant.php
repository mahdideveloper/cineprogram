<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the workspace in this order:
 * 1. subdomain of a central domain (studio.cineprogram.ir) or a custom domain
 * 2. X-Tenant header (mobile app / API)
 * 3. session "tenant_id" (local XAMPP without subdomains, workspace switcher)
 * A user may only enter a workspace they belong to (super admins excepted).
 */
class ResolveTenant
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next, string $mode = 'optional'): Response
    {
        $tenant = $this->fromHost($request)
            ?? $this->fromKey($request->header('X-Tenant'))
            ?? ($request->hasSession() ? $this->fromKey($request->session()->get('tenant_id')) : null);

        $user = $request->user();
        if ($tenant && $user && ! $user->is_super_admin && ! $user->belongsToTenant($tenant)) {
            $tenant = null;
        }

        if (! $tenant && $user && $mode === 'required') {
            $tenant = $user->tenants()->first();
            if ($tenant && $request->hasSession()) {
                $request->session()->put('tenant_id', $tenant->id);
            }
        }

        if (! $tenant && $mode === 'required') {
            if ($request->expectsJson()) {
                abort(404, 'Workspace not found.');
            }

            return redirect()->route('workspaces.create');
        }

        $this->context->set($tenant);
        if ($tenant) {
            $request->attributes->set('tenant', $tenant);
        }

        return $next($request);
    }

    private function fromHost(Request $request): ?Tenant
    {
        $host = strtolower($request->getHost());
        foreach (config('cineprogram.central_domains') as $central) {
            if ($host === $central) {
                return null;
            }
            if (str_ends_with($host, '.'.$central)) {
                $slug = substr($host, 0, -strlen('.'.$central));

                return $slug === 'www' ? null : Tenant::where('slug', $slug)->first();
            }
        }

        return Tenant::where('custom_domain', $host)->first();
    }

    private function fromKey(mixed $key): ?Tenant
    {
        if (! $key) {
            return null;
        }

        return is_numeric($key) ? Tenant::find($key) : Tenant::where('slug', $key)->first();
    }
}
