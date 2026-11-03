<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\ElectionSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class ElectionSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $setting = ElectionSetting::updateOrCreate(
            ['id' => 1],
            [
                'title' => 'Pemilihan Bupati dan Wakil Bupati Kabupaten Bogor 2026',
                'current_phase' => ElectionSetting::PHASE_BERLANGSUNG,
                'is_results_published' => false,
                'published_at' => null,
                'phase_updated_at' => now(),
                'total_dpt' => 3889441,
                'total_tps' => 15288,
            ]
        );

        if (AuditLog::count() === 0) {
            $admin = User::where('role', User::ROLE_SUPER_ADMIN)->first();
            $adminId = $admin?->id;
            $adminName = $admin?->name ?? 'Super Admin Bogor';

            $initialLogs = [
                [
                    'user_id' => $adminId,
                    'user_name' => $adminName,
                    'action' => 'auth.login',
                    'target_type' => User::class,
                    'target_id' => $adminId,
                    'description' => 'Autentikasi konsol Super Admin terverifikasi melalui gerbang terenkripsi.',
                    'details' => ['guard' => 'web', 'role' => 'super_admin', 'mfa_verified' => true],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'KPUD-Bogor-CommandConsole/1.2',
                ],
                [
                    'user_id' => $adminId,
                    'user_name' => $adminName,
                    'action' => 'phase.transition',
                    'target_type' => ElectionSetting::class,
                    'target_id' => $setting->id,
                    'description' => 'Transisi siklus pemilihan diaktifkan ke Fase 2: Berlangsung (Pemungutan Suara Aktif).',
                    'details' => ['from' => 'Draft', 'to' => 'Berlangsung', 'tps_ready' => 15288],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'KPUD-Bogor-CommandConsole/1.2',
                ],
                [
                    'user_id' => $adminId,
                    'user_name' => 'Sistem KPUD Kabupaten Bogor',
                    'action' => 'region.sync',
                    'target_type' => ElectionSetting::class,
                    'target_id' => $setting->id,
                    'description' => 'Sinkronisasi baseline geospasial 40 Kecamatan, 6 Dapil, dan 15.288 TPS selesai.',
                    'details' => ['districts' => 40, 'dapil' => 6, 'status' => 'verified'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'KPUD-GeoSync-Daemon/2.0',
                ],
                [
                    'user_id' => $adminId,
                    'user_name' => $adminName,
                    'action' => 'tabulation.lock_verify',
                    'target_type' => ElectionSetting::class,
                    'target_id' => $setting->id,
                    'description' => 'Gating publikasi hasil suara dikunci pada mode internal selama pemungutan berlangsung.',
                    'details' => ['is_results_published' => false, 'policy' => 'KPUD-Pleno-Gate'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'KPUD-Bogor-CommandConsole/1.2',
                ],
            ];

            foreach ($initialLogs as $logData) {
                AuditLog::create($logData);
            }
        }
    }
}
