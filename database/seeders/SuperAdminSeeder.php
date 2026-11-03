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
        User::updateOrCreate(
            ['email' => 'admin@bogorkab.go.id'],
            [
                'name' => 'Super Admin Bogor',
                'role' => User::ROLE_SUPER_ADMIN,
                'password' => Hash::make(env('SUPER_ADMIN_PASSWORD', 'AdminBogor2026!')),
                'email_verified_at' => now(),
            ]
        );
    }
}
