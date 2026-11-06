<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\District;
use App\Models\PollingStation;
use App\Models\Village;
use App\Models\Voter;
use App\Support\NikBogorValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CitizenReportController extends Controller
{
    /**
     * Store a citizen relocation report & register voter for Pilkades.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'regex:/^[0-9]{16}$/'],
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'village_id' => ['required', 'integer', 'exists:villages,id'],
        ], [
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.size' => 'NIK harus berjumlah tepat 16 digit angka.',
            'nik.regex' => 'NIK hanya boleh berupa deretan angka tanpa spasi.',
            'name.required' => 'Nama lengkap wajib diisi sesuai KTP.',
            'address.required' => 'Alamat lengkap domisili wajib diisi.',
            'district_id.required' => 'Kecamatan domisili tujuan di Kabupaten Bogor wajib dipilih.',
            'village_id.required' => 'Desa domisili tujuan untuk Pilkades wajib dipilih.',
            'district_id.exists' => 'Kecamatan yang dipilih tidak valid.',
            'village_id.exists' => 'Desa yang dipilih tidak valid.',
        ]);

        // Ensure village belongs to the selected district
        $village = Village::with('district')
            ->where('id', $validated['village_id'])
            ->where('district_id', $validated['district_id'])
            ->first();

        if (! $village) {
            return response()->json([
                'success' => false,
                'message' => 'Desa yang dipilih tidak berada di dalam wilayah Kecamatan tersebut.',
            ], 422);
        }

        $prefix = substr($validated['nik'], 0, 4);
        $originRegion = NikBogorValidator::getRegionNameByPrefix($prefix);

        return DB::transaction(function () use ($validated, $village, $originRegion, $request) {
            // 1. Create or update citizen report
            $report = CitizenReport::create([
                'nik' => $validated['nik'],
                'name' => $validated['name'],
                'address' => $validated['address'],
                'district_id' => $validated['district_id'],
                'village_id' => $validated['village_id'],
                'origin_region' => $originRegion,
                'status' => 'approved',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // 2. Ensure voter is registered in the voters table for Pilkades in this village
            $pollingStation = PollingStation::where('village_id', $validated['village_id'])->first();

            $voter = Voter::where('nik', $validated['nik'])->first();
            if ($voter) {
                $voter->update([
                    'district_id' => $validated['district_id'],
                    'village_id' => $validated['village_id'],
                    'polling_station_id' => $pollingStation?->id ?? $voter->polling_station_id,
                    'name' => $validated['name'],
                ]);
            } else {
                $voter = Voter::create([
                    'district_id' => $validated['district_id'],
                    'village_id' => $validated['village_id'],
                    'polling_station_id' => $pollingStation?->id,
                    'nik' => $validated['nik'],
                    'name' => $validated['name'],
                    'has_voted' => false,
                ]);
            }

            // 3. Record Audit Log for governance and transparency
            AuditLog::record(
                action: 'citizen_report.relocated',
                description: "Pendaftaran warga pindah domisili NIK {$validated['nik']} ({$validated['name']}) asal {$originRegion} ke {$village->name}, Kecamatan {$village->district?->name}.",
                target: $report,
                details: [
                    'nik' => $validated['nik'],
                    'name' => $validated['name'],
                    'origin_region' => $originRegion,
                    'district' => $village->district?->name,
                    'village' => $village->name,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => "Pendaftaran warga pindah domisili berhasil! NIK {$validated['nik']} atas nama {$validated['name']} kini telah terdaftar resmi sebagai pemilih Pilkades di {$village->name}, Kecamatan {$village->district?->name}.",
                'data' => [
                    'nik' => $validated['nik'],
                    'name' => $validated['name'],
                    'village_name' => $village->name,
                    'district_name' => $village->district?->name,
                ],
            ]);
        });
    }
}
