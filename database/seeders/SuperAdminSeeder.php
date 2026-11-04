<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('SUPER_ADMIN_PASSWORD');

        // Production must never fall back to a committed default credential.
        if (! $password && app()->environment('production')) {
            throw new \RuntimeException('SUPER_ADMIN_PASSWORD wajib di-set pada environment production.');
        }

        User::updateOrCreate(
            ['email' => 'admin@bogorkab.go.id'],
            [
                'name' => 'Super Admin Bogor',
                'role' => User::ROLE_SUPER_ADMIN,
                'password' => Hash::make($password ?? 'AdminBogor2026!'),
                'email_verified_at' => now(),
            ]
        );
    }
}
