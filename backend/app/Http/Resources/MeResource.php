<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** The signed-in user's own profile. Only place a phone number is returned. */
class MeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'avatar_url' => $this->avatar_url,
            'is_super_admin' => (bool) $this->is_super_admin,
            'tenants' => $this->tenants->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug, 'role' => $t->pivot->role]),
        ];
    }
}
