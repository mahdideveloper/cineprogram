<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $tenant = app(TenantContext::class)->get();

        return [
            ...parent::share($request),
            'app' => ['name' => 'سینه‌پروگرام', 'reverb' => [
                'key' => config('broadcasting.connections.reverb.key'),
                'host' => config('broadcasting.connections.reverb.options.host'),
                'port' => config('broadcasting.connections.reverb.options.port'),
                'scheme' => config('broadcasting.connections.reverb.options.scheme'),
                'enabled' => config('broadcasting.default') === 'reverb',
            ]],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone, // own phone only
                    'avatar_url' => $user->avatar_url,
                    'is_super_admin' => (bool) $user->is_super_admin,
                ] : null,
                'unread' => fn () => $user ? $user->unreadNotifications()->count() : 0,
            ],
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'read_only' => $tenant->isReadOnly(),
                'role' => $user?->tenantRole($tenant),
            ] : null,
            'tenants' => fn () => $user ? $user->tenants()->get(['tenants.id', 'tenants.name', 'tenants.slug'])->map->only('id', 'name', 'slug') : [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'otp' => fn () => $request->session()->get('otp'),
            ],
        ];
    }
}
