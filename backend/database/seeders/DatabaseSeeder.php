<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        // Super admin of the platform (set SUPER_ADMIN_PHONE in .env).
        if ($phone = env('SUPER_ADMIN_PHONE')) {
            User::updateOrCreate(['phone' => User::normalizePhone($phone)], ['name' => 'مدیر سینه‌پروگرام', 'phone_verified_at' => now()])
                ->forceFill(['is_super_admin' => true])->save();
        }

        if (app()->environment('local', 'testing') || env('SEED_DEMO')) {
            $this->call(DemoSeeder::class);
        }
    }
}
