<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\CitizenReport;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\Village;
use App\Models\Vote;
use App\Models\Voter;
use App\Support\NikBogorValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $voter = null;
        if (! empty($sessionVoter['voter_id'])) {
            $voter = Voter::with(['district', 'village', 'pollingStation'])->find($sessionVoter['voter_id']);
        }
        if (! $voter && ! empty($sessionVoter['nik'])) {
            $voter = Voter::with(['district', 'village', 'pollingStation'])->where('nik', $sessionVoter['nik'])->first();
        }

        $villageId = $voter?->village_id ?? ($sessionVoter['village_id'] ?? null);

        $candidates = Candidate::query()
            ->when($villageId, function ($query, $villageId) {
                $query->where('village_id', $villageId);
            }, function ($query) {
                $query->whereNull('village_id');
            })
            ->ordered()
            ->active()
            ->get();

        if ($candidates->isEmpty()) {
            $candidates = Candidate::query()
                ->whereNull('village_id')
                ->ordered()
                ->active()
                ->get();
        }

        $initialCandidates = $candidates->map(function (Candidate $c) {
            return [
                'id' => $c->id,
                'ballot_number' => $c->ballot_number,
                'ballot_number_formatted' => sprintf('%02d', $c->ballot_number),
                'bupati_name' => $c->bupati_name,
                'vice_bupati_name' => $c->vice_bupati_name,
                'kades_name' => $c->kades_name,
                'wakades_name' => $c->wakades_name,
                'pair_title' => $c->pair_title,
                'photo_url' => $c->photo_url,
                'vision' => $c->vision,
                'mission' => $c->mission,
                'village_id' => $c->village_id,
                'is_village_level' => ! empty($c->village_id),
            ];
        })->values()->all();

        $electionSetting = ElectionSetting::current();
        $prefilledNik = '';

        return view('pages.bilik-suara', compact('electionSetting', 'candidates', 'initialCandidates', 'prefilledNik', 'voter'));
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

        /** @var Voter|null $voter */
        $voter = Voter::query()
            ->with(['district', 'village', 'pollingStation'])
            ->where('nik', $validated['nik'])
            ->first();

        // 1. Region check MUST run before phase gate: if voter is not registered in DPT,
        //    non-Kabupaten Bogor NIKs are rejected by region, regardless of election phase.
        if (! $voter) {
            $pendingReport = CitizenReport::query()
                ->where('nik', $validated['nik'])
                ->where('status', 'pending')
                ->exists();

            if ($pendingReport) {
                return response()->json([
                    'success' => false,
                    'state' => 'menunggu_verifikasi',
                    'message' => 'Pelaporan pindah domisili NIK ini sedang menunggu verifikasi petugas (estimasi 1-3 hari kerja). Anda belum terdaftar sebagai pemilih sampai laporan disetujui.',
                ], 422);
            }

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
        }

        $electionSetting = ElectionSetting::current();

        if (! $voter && $this->demoProvisioningEnabled() && $validated['nik'] === self::DEMO_NIK) {
            $cibinongDistrict = District::where('name', 'Cibinong')->first() ?? District::first();
            $cibinongVillage = $cibinongDistrict?->villages()?->first();
            $cibinongStation = $cibinongDistrict?->pollingStations()?->first();
            $voter = Voter::create([
                'nik' => self::DEMO_NIK,
                'name' => 'Argakina Balu',
                'district_id' => $cibinongDistrict?->id,
                'village_id' => $cibinongVillage?->id,
                'polling_station_id' => $cibinongStation?->id,
                'has_voted' => false,
            ]);
            $voter->load(['district', 'village', 'pollingStation']);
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
                    'village' => $voter->village?->name ?? 'Semua Desa',
                    'tps' => $tpsLabel,
                    'quota' => 1,
                ],
            ], 422);
        }

        $request->session()->put('verified_voter', [
            'nik' => $voter->nik,
            'voter_id' => $voter->id,
            'district_id' => $voter->district_id,
            'village_id' => $voter->village_id,
            'verified_at' => now()->timestamp,
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        $candidates = Candidate::query()
            ->when($voter->village_id, function ($query, $villageId) {
                $query->where('village_id', $villageId);
            }, function ($query) {
                $query->whereNull('village_id');
            })
            ->ordered()
            ->active()
            ->get();

        if ($candidates->isEmpty()) {
            $candidates = Candidate::query()
                ->whereNull('village_id')
                ->ordered()
                ->active()
                ->get();
        }

        $candidateData = $candidates->map(function (Candidate $c) {
            return [
                'id' => $c->id,
                'ballot_number' => $c->ballot_number,
                'ballot_number_formatted' => sprintf('%02d', $c->ballot_number),
                'bupati_name' => $c->bupati_name,
                'vice_bupati_name' => $c->vice_bupati_name,
                'kades_name' => $c->kades_name,
                'wakades_name' => $c->wakades_name,
                'pair_title' => $c->pair_title,
                'photo_url' => $c->photo_url,
                'vision' => $c->vision,
                'mission' => $c->mission,
                'village_id' => $c->village_id,
                'is_village_level' => ! empty($c->village_id),
            ];
        });

        return response()->json([
            'success' => true,
            'state' => 'eligible',
            'message' => 'NIK terverifikasi pada DPT. Hak suara aktif: 1 suara.',
            'voter' => [
                'name' => $voter->name,
                'masked_nik' => substr($voter->nik, 0, 6).'******'.substr($voter->nik, -4),
                'district' => $voter->district?->name ?? 'Kabupaten Bogor',
                'village' => $voter->village?->name ?? 'Semua Desa',
                'tps' => $tpsLabel,
                'quota' => 1,
            ],
            'candidates' => $candidateData,
        ]);
    }

    /**
     * Submit an anonymous ballot vote and lock the citizen's quota.
     *
     * The ballot is bound to the server-side verified session: a vote may only
     * be cast for the NIK that this session actually verified, while the
     * verification window is still open. Direct POSTs for arbitrary NIKs fail.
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
            $isRegisteredRelocated = Voter::where('nik', $validated['nik'])->exists();
            if (! $isRegisteredRelocated) {
                return response()->json([
                    'success' => false,
                    'message' => 'NIK tidak sah: Pemungutan suara hanya diperuntukkan bagi warga ber-KTP Kabupaten Bogor (Kode NIK: 3201) atau warga pindah domisili terdaftar.',
                ], 422);
            }
        }

        // Session binding: the NIK on the ballot must be the NIK this session
        // verified, inside its validity window (15 minutes).
        $sessionVoter = $request->session()->get('verified_voter');
        $sessionValid = is_array($sessionVoter)
            && ! empty($sessionVoter['nik'])
            && (! isset($sessionVoter['expires_at']) || now()->timestamp <= $sessionVoter['expires_at']);

        if (! $sessionValid || $sessionVoter['nik'] !== $validated['nik']) {
            return response()->json([
                'success' => false,
                'state' => 'session_expired',
                'message' => 'Sesi verifikasi NIK tidak ditemukan, telah berakhir, atau tidak sesuai. Silakan verifikasi ulang NIK Anda.',
            ], 422);
        }

        return DB::transaction(function () use ($validated, $request) {
            /** @var Voter|null $voter */
            $voter = Voter::query()
                ->where('nik', $validated['nik'])
                ->lockForUpdate()
                ->first();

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

            // Village scope guard: village-scoped pairs only accept voters
            // registered in the SAME village. A voter without a registered
            // village must not slip past the scope check.
            if ($candidate->village_id && $candidate->village_id !== $voter->village_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pasangan calon tidak sesuai dengan desa tempat Anda terdaftar.',
                ], 422);
            }

            // 1. Lock voter quota (Luber Jurdil: voter table does NOT store candidate_id)
            $voter->has_voted = true;
            $voter->voted_at = now();
            $voter->save();

            // 2. Increment candidate vote count atomically
            $candidate->increment('votes_count');

            // 3. Increment all aggregation counters so tabulation stays consistent
            if ($voter->village_id) {
                $village = Village::find($voter->village_id);
                if ($village) {
                    $village->increment('votes_count');
                    $dpt = max(1, (int) $village->total_dpt);
                    $village->update([
                        'persentase' => round(($village->votes_count / $dpt) * 100, 2),
                        'status' => 'Sedang Berlangsung',
                    ]);
                }
            }
            if ($voter->district_id && $voter->district) {
                $voter->district->increment('votes_count');
            }
            if ($voter->polling_station_id && $voter->pollingStation) {
                $voter->pollingStation->increment('votes_count');
            }

            // 4. Anonymous per-ballot trail for recount and audit
            $ballotHash = hash('sha256', Str::uuid()->toString().'|'.microtime(true).'|'.(string) $candidate->id);
            $vote = Vote::create([
                'district_id' => $voter->district_id ?? $candidate->village?->district_id,
                'village_id' => $voter->village_id ?? $candidate->village_id,
                'polling_station_id' => $voter->polling_station_id,
                'candidate_id' => $candidate->id,
                'ballot_hash' => $ballotHash,
                'created_at' => now(),
            ]);

            // 5. Immutable audit trail (no NIK or other PII recorded)
            AuditLog::record(
                action: 'vote.cast',
                description: 'Suara sah pemilih berhasil disimpan secara aman dan anonim.',
                target: $vote,
                details: [
                    'ballot_hash' => $ballotHash,
                    'district_id' => $voter->district_id,
                    'village_id' => $voter->village_id,
                    'timestamp' => now()->toIso8601String(),
                ]
            );

            // 6. Generate anonymous cryptographic receipt code
            $rawSecret = (string) $voter->id.(string) $voter->voted_at?->timestamp.(string) config('app.key');
            $receiptCode = strtoupper(substr(hash('sha256', $rawSecret), 0, 12));

            $formattedTime = $voter->voted_at
                ? $voter->voted_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB'
                : now()->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB';

            // 7. Invalidate verification session to prevent reuse
            $request->session()->forget('verified_voter');

            return response()->json([
                'success' => true,
                'message' => 'Suara Anda telah sah tersimpan secara rahasia.',
                'receipt' => [
                    'code' => $receiptCode,
                    'timestamp' => $formattedTime,
                    'district' => $voter->district?->name ?? 'Kabupaten Bogor',
                    'village' => $voter->village?->name ?? '-',
                    'tps' => $voter->pollingStation ? 'TPS '.str_pad((string) $voter->pollingStation->tps_number, 3, '0', STR_PAD_LEFT) : 'TPS Khusus',
                ],
            ]);
        });
    }
}
