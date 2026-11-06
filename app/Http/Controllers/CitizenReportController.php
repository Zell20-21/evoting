<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\Village;
use App\Support\NikBogorValidator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CitizenReportController extends Controller
{
    /**
     * Store a citizen relocation report for officer verification.
     *
     * The report is stored as "pending": voter registration happens only
     * after a super admin approves it via the admin verification workflow.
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

        // Friendly pre-check. The unique active_nik index is the final guard
        // for two requests racing past this query.
        $activeReport = $this->activeReportFor($validated['nik']);

        if ($activeReport) {
            return $this->duplicateResponse($activeReport, $validated['nik']);
        }

        try {
            return DB::transaction(function () use ($validated, $village, $originRegion, $request) {
                // 1. Store the report as pending: a polling officer (super admin)
                //    must verify and approve it before the submitter becomes a voter.
                $report = CitizenReport::create([
                    'nik' => $validated['nik'],
                    'name' => $validated['name'],
                    'address' => $validated['address'],
                    'district_id' => $validated['district_id'],
                    'village_id' => $validated['village_id'],
                    'origin_region' => $originRegion,
                    'status' => 'pending',
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                // 2. Record Audit Log for governance and transparency
                AuditLog::record(
                    action: 'citizen_report.relocated',
                    description: "Laporan pindah domisili NIK {$validated['nik']} ({$validated['name']}) asal {$originRegion} ke {$village->name}, Kecamatan {$village->district?->name} menunggu verifikasi petugas.",
                    target: $report,
                    details: [
                        'nik' => $validated['nik'],
                        'name' => $validated['name'],
                        'origin_region' => $originRegion,
                        'district' => $village->district?->name,
                        'village' => $village->name,
                        'status' => 'pending',
                    ]
                );

                return response()->json([
                    'success' => true,
                    'message' => "Laporan pindah domisili NIK {$validated['nik']} atas nama {$validated['name']} berhasil dikirim dan menunggu verifikasi petugas Pilkades. Setelah disetujui, Anda terdaftar otomatis sebagai pemilih di {$village->name}, Kecamatan {$village->district?->name}.",
                    'data' => [
                        'nik' => $validated['nik'],
                        'name' => $validated['name'],
                        'village_name' => $village->name,
                        'district_name' => $village->district?->name,
                    ],
                ]);
            });
        } catch (QueryException $exception) {
            // The unique active_nik index rejected a concurrent duplicate.
            $activeReport = $this->activeReportFor($validated['nik']);

            if ($activeReport) {
                return $this->duplicateResponse($activeReport, $validated['nik']);
            }

            throw $exception;
        }
    }

    private function activeReportFor(string $nik): ?CitizenReport
    {
        return CitizenReport::query()
            ->where('nik', $nik)
            ->whereIn('status', ['pending', 'approved'])
            ->latest('created_at')
            ->first();
    }

    private function duplicateResponse(CitizenReport $activeReport, string $nik): JsonResponse
    {
        $waiting = $activeReport->status === 'pending';

        return response()->json([
            'success' => false,
            'state' => $waiting ? 'duplicate_pending' : 'duplicate_approved',
            'status' => $activeReport->status,
            'submitted_at' => $activeReport->created_at?->toIso8601String(),
            'message' => $waiting
                ? "NIK {$nik} sudah pernah dilaporkan pada "
                    .$activeReport->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB'
                    .' dan masih menunggu verifikasi petugas (estimasi 1-3 hari kerja). Tidak perlu mengirim ulang.'
                : "NIK {$nik} sudah disetujui dan terdaftar sebagai pemilih di "
                    .($activeReport->village?->name ?? 'desa tujuan')
                    .'. Tidak perlu melapor lagi.',
        ], 409);
    }
}
