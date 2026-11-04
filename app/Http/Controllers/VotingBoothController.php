<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\Voter;
use App\Support\NikBogorValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VotingBoothController extends Controller
{
    /**
     * Demo NIK only auto-provisioned outside production; in production the DPT is authoritative.
     */
    protected const DEMO_NIK = '3201041108050005';

    /**
     * Determine whether the hardcoded demo voter may be auto-provisioned.
     * In production, the official DPT database is strictly authoritative.
     */
    protected function demoProvisioningEnabled(): bool
    {
        return ! app()->environment('production') && (bool) config('app.demo_mode', false);
    }

    /**
     * Display the digital voting booth (kiosk view).
     *
     * Requires a valid server-side verified voter session from verifyNik.
     * Direct URL access without verification is redirected to the landing page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $sessionVoter = $request->session()->get('verified_voter');
        $isVerified = $sessionVoter
            && ! empty($sessionVoter['nik'])
            && (! isset($sessionVoter['expires_at']) || now()->timestamp <= $sessionVoter['expires_at']);

        if (! $isVerified) {
            return redirect()->route('landing')->with('warning', 'Silakan verifikasi NIK Anda terlebih dahulu sebelum masuk ke bilik suara.');
        }

        $electionSetting = ElectionSetting::current();
        $candidates = Candidate::query()
            ->ordered()
            ->active()
            ->get();

        $prefilledNik = '';

        return view('pages.bilik-suara', compact('electionSetting', 'candidates', 'prefilledNik'));
    }

    /**
     * Verify NIK and quota eligibility before revealing ballot.
     */
    public function verifyNik(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'regex:/^[0-9]{16}$/'],
        ], [
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.size' => 'NIK harus berjumlah tepat 16 digit.',
            'nik.regex' => 'NIK hanya boleh berupa deretan angka tanpa spasi.',
        ]);

        // 1. Region check MUST run before phase gate so non-Kabupaten Bogor NIKs
        //    are always rejected by region, regardless of election phase.
        $bogorCheck = NikBogorValidator::validate($validated['nik']);
        if (! $bogorCheck['is_kabupaten_bogor']) {
            return response()->json([
                'success' => false,
                'state' => 'bukan_kabupaten_bogor',
                'message' => $bogorCheck['message'],
                'region' => $bogorCheck['region_name'],
                'region_code' => $bogorCheck['region_code'],
            ], 422);
        }

        $electionSetting = ElectionSetting::current();

        /** @var Voter|null $voter */
        $voter = Voter::query()
            ->with(['district', 'pollingStation'])
            ->where('nik', $validated['nik'])
            ->first();

        if (! $voter && $this->demoProvisioningEnabled() && $validated['nik'] === self::DEMO_NIK) {
            $cibinongDistrict = District::where('name', 'Cibinong')->first() ?? District::first();
            $cibinongStation = $cibinongDistrict?->pollingStations()?->first();
            $voter = Voter::create([
                'nik' => self::DEMO_NIK,
                'name' => 'Argakina Balu',
                'district_id' => $cibinongDistrict?->id,
                'polling_station_id' => $cibinongStation?->id,
                'has_voted' => false,
            ]);
            $voter->load(['district', 'pollingStation']);
        }

        if (! $voter) {
            return response()->json([
                'success' => false,
                'state' => 'not_found',
                'message' => 'NIK tidak terdaftar dalam Daftar Pemilih Tetap (DPT) Kabupaten Bogor.',
            ], 404);
        }

        if ($voter->has_voted) {
            $waktuMemilih = $voter->voted_at
                ? $voter->voted_at->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB'
                : 'sesi sebelumnya';

            return response()->json([
                'success' => false,
                'state' => 'already_voted',
                'message' => "Hak suara untuk NIK ini sudah digunakan pada {$waktuMemilih}. Kuota suara: 0.",
            ], 422);
        }

        $tpsLabel = $voter->pollingStation
            ? 'TPS '.str_pad((string) $voter->pollingStation->tps_number, 3, '0', STR_PAD_LEFT)
            : 'TPS Terdaftar';

        // 2. Phase gate AFTER region + DPT checks: honest status for a registered voter
        //    without opening the booth or storing a session that invites the loop.
        if (! $electionSetting->isVotingActive()) {
            return response()->json([
                'success' => false,
                'state' => 'inactive',
                'message' => 'Anda terdaftar pada DPT Kabupaten Bogor, tetapi pemungutan suara belum dibuka (tahapan saat ini: '.$electionSetting->current_phase.'). Silakan kembali saat pemungutan dibuka.',
                'voter' => [
                    'name' => $voter->name,
                    'masked_nik' => substr($voter->nik, 0, 6).'******'.substr($voter->nik, -4),
                    'district' => $voter->district?->name ?? 'Kabupaten Bogor',
                    'tps' => $tpsLabel,
                    'quota' => 1,
                ],
            ], 422);
        }

        $request->session()->put('verified_voter', [
            'nik' => $voter->nik,
            'voter_id' => $voter->id,
            'verified_at' => now()->timestamp,
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        return response()->json([
            'success' => true,
            'state' => 'eligible',
            'message' => 'NIK terverifikasi pada DPT. Hak suara aktif: 1 suara.',
            'voter' => [
                'name' => $voter->name,
                'masked_nik' => substr($voter->nik, 0, 6).'******'.substr($voter->nik, -4),
                'district' => $voter->district?->name ?? 'Kabupaten Bogor',
                'tps' => $tpsLabel,
                'quota' => 1,
            ],
        ]);
    }

    /**
     * Submit an anonymous ballot vote and lock the citizen's quota.
     */
    public function submitVote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'regex:/^[0-9]{16}$/'],
            'candidate_id' => ['required', 'integer', 'exists:candidates,id'],
        ], [
            'nik.required' => 'NIK pemilih wajib disertakan.',
            'candidate_id.required' => 'Pilihan pasangan calon wajib ditentukan.',
            'candidate_id.exists' => 'Pasangan calon yang dipilih tidak terdaftar.',
        ]);

        $electionSetting = ElectionSetting::current();
        if (! $electionSetting->isVotingActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Pemungutan suara saat ini belum dibuka atau telah selesai.',
            ], 422);
        }

        if (! NikBogorValidator::isKabupatenBogor($validated['nik'])) {
            return response()->json([
                'success' => false,
                'message' => 'NIK tidak sah: Pemungutan suara hanya diperuntukkan bagi warga ber-KTP Kabupaten Bogor (Kode NIK: 3201).',
            ], 422);
        }

        return DB::transaction(function () use ($validated, $request) {
            /** @var Voter|null $voter */
            $voter = Voter::query()
                ->where('nik', $validated['nik'])
                ->lockForUpdate()
                ->first();

            if (! $voter && $this->demoProvisioningEnabled() && $validated['nik'] === self::DEMO_NIK) {
                $cibinongDistrict = District::where('name', 'Cibinong')->first() ?? District::first();
                $cibinongStation = $cibinongDistrict?->pollingStations()?->first();
                $voter = Voter::create([
                    'nik' => self::DEMO_NIK,
                    'name' => 'Argakina Balu',
                    'district_id' => $cibinongDistrict?->id,
                    'polling_station_id' => $cibinongStation?->id,
                    'has_voted' => false,
                ]);
            }

            if (! $voter) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pemilih tidak ditemukan pada DPT.',
                ], 404);
            }

            if ($voter->has_voted) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hak suara untuk NIK ini sudah digunakan. Percobaan pemungutan ganda ditolak.',
                ], 422);
            }

            /** @var Candidate|null $candidate */
            $candidate = Candidate::query()
                ->where('id', $validated['candidate_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $candidate) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pasangan calon yang dipilih tidak aktif atau tidak valid.',
                ], 422);
            }

            // 1. Lock voter quota (Luber Jurdil: voter table does NOT store candidate_id)
            $voter->has_voted = true;
            $voter->voted_at = now();
            $voter->save();

            // 2. Increment candidate vote count atomically
            $candidate->increment('votes_count');

            // 3. Increment regional aggregation counters if voter has district or TPS assigned
            if ($voter->polling_station_id && $voter->pollingStation) {
                $voter->pollingStation->increment('votes_count');
            }
            if ($voter->district_id && $voter->district) {
                $voter->district->increment('votes_count');
            }

            // 4. Generate anonymous cryptographic receipt code
            $rawSecret = (string) $voter->id.(string) $voter->voted_at?->timestamp.(string) config('app.key');
            $receiptCode = strtoupper(substr(hash('sha256', $rawSecret), 0, 12));

            $formattedTime = $voter->voted_at
                ? $voter->voted_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB'
                : now()->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB';

            // 5. Invalidate verification session to prevent reuse
            $request->session()->forget('verified_voter');

            return response()->json([
                'success' => true,
                'message' => 'Suara Anda telah sah tersimpan secara rahasia.',
                'receipt' => [
                    'code' => $receiptCode,
                    'timestamp' => $formattedTime,
                    'district' => $voter->district?->name ?? 'Kabupaten Bogor',
                    'tps' => $voter->pollingStation ? 'TPS '.str_pad((string) $voter->pollingStation->tps_number, 3, '0', STR_PAD_LEFT) : 'TPS Khusus',
                ],
            ]);
        });
    }
}
