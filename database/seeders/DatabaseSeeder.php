<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (User::query()->where('is_admin', true)->exists()) {
            return;
        }

        $firstUser = User::query()->orderBy('id')->first();
        if ($firstUser) {
            $firstUser->forceFill(['is_admin' => true, 'access_permissions' => null])->save();
            return;
        }

        $admin = User::query()->create([
            'name' => env('ADMIN_NAME', 'Main Admin'),
            'email' => env('ADMIN_EMAIL', 'admin@gmail.com'),
            'password' => Hash::make(env('ADMIN_PASSWORD', '12345678')),
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['is_admin' => true, 'access_permissions' => null])->save();
    }
}
