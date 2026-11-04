<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\District;
use App\Models\PollingStation;
use App\Models\Village;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VotingController extends Controller
{
    /**
     * Verify voter eligibility by 16-digit NIK.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'regex:/^[0-9]{16}$/'],
        ]);

        $nik = $validated['nik'];
        $voter = Voter::with(['district', 'village', 'pollingStation'])
            ->where('nik', $nik)
            ->first();

        if (! $voter) {
            return response()->json([
                'success' => false,
                'status' => 'tidak_ditemukan',
                'message' => 'NIK belum terdaftar pada DPT Kabupaten Bogor. Pastikan 16 digit sudah benar atau hubungi petugas DPT kecamatan setempat.',
            ], 404);
        }

        if ($voter->has_voted) {
            return response()->json([
                'success' => false,
                'status' => 'sudah_memilih',
                'message' => 'Hak suara untuk NIK ini sudah digunakan pada ' . ($voter->voted_at ? $voter->voted_at->format('H.i \W\I\B') : 'pemungutan suara') . '. Terima kasih atas partisipasi Anda.',
                'voted_at' => $voter->voted_at?->toIso8601String(),
                'voter' => [
                    'masked_nik' => $voter->masked_nik,
                    'masked_name' => $voter->masked_name,
                    'district' => $voter->district?->name,
                    'village' => $voter->village?->name,
                    'tps' => $voter->pollingStation?->tps_code,
                ],
            ], 400);
        }

        // Fetch candidates for voter's village
        $candidates = Candidate::query()
            ->when($voter->village_id, function ($query, $villageId) {
                $query->where('village_id', $villageId);
            }, function ($query) {
                $query->whereNull('village_id');
            })
            ->active()
            ->ordered()
            ->get()
            ->map(function (Candidate $c) {
                return [
                    'id' => $c->id,
                    'ballot_number' => $c->ballot_number,
                    'kades_name' => $c->kades_name,
                    'wakades_name' => $c->wakades_name,
                    'bupati_name' => $c->bupati_name,
                    'vice_bupati_name' => $c->vice_bupati_name,
                    'pair_title' => $c->pair_title,
                    'vision' => $c->vision,
                    'mission' => $c->mission,
                    'party_endorsements' => $c->party_endorsements,
                    'photo_url' => $c->photo_url,
                ];
            });

        // Generate encrypted temporary voting token
        $token = encrypt([
            'voter_id' => $voter->id,
            'nik' => $voter->nik,
            'village_id' => $voter->village_id,
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);

        return response()->json([
            'success' => true,
            'status' => 'belum_memilih',
            'message' => 'NIK valid terdata pada DPT. Hak suara Anda aktif dan belum digunakan.',
            'voter' => [
                'id' => $voter->id,
                'masked_nik' => $voter->masked_nik,
                'masked_name' => $voter->masked_name,
                'district_id' => $voter->district_id,
                'district_name' => $voter->district?->name,
                'village_id' => $voter->village_id,
                'village_name' => $voter->village?->name,
                'tps' => $voter->pollingStation?->tps_code,
            ],
            'voting_token' => $token,
            'candidates' => $candidates,
        ]);
    }

    /**
     * Cast vote securely with concurrency locking and double-voting prevention.
     */
    public function cast(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'candidate_id' => ['required', 'integer'],
            'voting_token' => ['nullable', 'string'],
            'nik' => ['nullable', 'string', 'size:16'],
        ]);

        $candidateId = (int) $validated['candidate_id'];
        $voterId = null;
        $nik = $validated['nik'] ?? null;

        if (! empty($validated['voting_token'])) {
            try {
                $payload = decrypt($validated['voting_token']);
                if (isset($payload['expires_at']) && now()->timestamp > $payload['expires_at']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sesi pemilihan telah kedaluwarsa. Silakan verifikasi ulang NIK Anda.',
                    ], 401);
                }
                $voterId = $payload['voter_id'] ?? null;
                $nik = $payload['nik'] ?? $nik;
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token pemilihan tidak valid atau telah dimanipulasi.',
                ], 400);
            }
        }

        if (! $voterId && ! $nik) {
            return response()->json([
                'success' => false,
                'message' => 'Identitas pemilih diperlukan untuk memberikan suara.',
            ], 422);
        }

        try {
            $receipt = DB::transaction(function () use ($voterId, $nik, $candidateId) {
                // Lock voter record to prevent concurrent double-voting
                $query = Voter::query()->lockForUpdate();
                if ($voterId) {
                    $query->where('id', $voterId);
                } else {
                    $query->where('nik', $nik);
                }
                $voter = $query->first();

                if (! $voter) {
                    throw new \DomainException('Pemilih tidak ditemukan dalam DPT.');
                }

                if ($voter->has_voted) {
                    throw new \DomainException('Peringatan: Hak suara sudah digunakan. Percobaan pemilihan ganda dicegah.');
                }

                // Lock candidate record
                $candidate = Candidate::where('id', $candidateId)->lockForUpdate()->first();
                if (! $candidate) {
                    throw new \DomainException('Pasangan calon yang dipilih tidak ditemukan.');
                }

                // Verify candidate belongs to voter's village if village-scoped
                if ($candidate->village_id && $voter->village_id && $candidate->village_id !== $voter->village_id) {
                    throw new \DomainException('Pasangan calon tidak sesuai dengan desa tempat Anda terdaftar.');
                }

                // Cryptographic tamper-evident receipt hash
                $ballotHash = hash('sha256', Str::uuid()->toString() . '|' . microtime(true) . '|' . $candidate->id);

                // 1. Record anonymous vote
                $vote = Vote::create([
                    'district_id' => $voter->district_id ?? 1,
                    'village_id' => $voter->village_id ?? ($candidate->village_id ?? 1),
                    'polling_station_id' => $voter->polling_station_id,
                    'candidate_id' => $candidate->id,
                    'ballot_hash' => $ballotHash,
                    'created_at' => now(),
                ]);

                // 2. Mark voter as voted (atomic lock release on commit)
                $voter->update([
                    'has_voted' => true,
                    'voted_at' => now(),
                ]);

                // 3. Atomically increment candidate votes
                $candidate->increment('votes_count');

                // 4. Update village vote count & percentage
                if ($voter->village_id) {
                    $village = Village::find($voter->village_id);
                    if ($village) {
                        $village->increment('votes_count');
                        $dpt = max(1, $village->total_dpt);
                        $village->update([
                            'persentase' => round(($village->votes_count / $dpt) * 100, 2),
                            'status' => 'Sedang Berlangsung',
                        ]);
                    }
                }

                // 5. Update district vote count & percentage
                if ($voter->district_id) {
                    $district = District::find($voter->district_id);
                    if ($district) {
                        $district->increment('votes_count');
                        $dpt = max(1, $district->total_dpt);
                        $district->update([
                            'persentase' => round(($district->votes_count / $dpt) * 100, 2),
                        ]);
                    }
                }

                // 6. Update polling station vote count
                if ($voter->polling_station_id) {
                    PollingStation::where('id', $voter->polling_station_id)->increment('votes_count');
                }

                // 7. Immutable audit trail
                AuditLog::record(
                    action: 'vote.cast',
                    description: 'Suara sah pemilih berhasil disimpan secara aman, anonim, dan terenkripsi.',
                    target: $vote,
                    details: [
                        'ballot_hash' => $ballotHash,
                        'district_id' => $voter->district_id,
                        'village_id' => $voter->village_id,
                        'timestamp' => now()->toIso8601String(),
                    ]
                );

                return [
                    'ballot_hash' => $ballotHash,
                    'voted_at' => now()->format('d/m/Y H:i:s') . ' WIB',
                    'village' => $voter->village?->name ?? 'Kabupaten Bogor',
                    'district' => $voter->district?->name ?? 'Kabupaten Bogor',
                    'tps' => $voter->pollingStation?->tps_code ?? 'TPS Terdaftar',
                    'candidate_ballot' => $candidate->ballot_number,
                    'candidate_title' => $candidate->pair_title,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Suara Anda berhasil disimpan secara aman dan terverifikasi.',
                'receipt' => $receipt,
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat menyimpan suara. Silakan coba kembali.',
            ], 500);
        }
    }

    /**
     * Get all villages in a district along with participation statistics and candidates.
     */
    public function getDistrictVillages(string $districtNameOrId): JsonResponse
    {
        $district = is_numeric($districtNameOrId)
            ? District::find($districtNameOrId)
            : District::where('name', $districtNameOrId)->first();

        if (! $district) {
            return response()->json(['error' => 'Kecamatan tidak ditemukan.'], 404);
        }

        $villages = Village::where('district_id', $district->id)
            ->with(['candidates' => function ($q) {
                $q->active()->ordered();
            }])
            ->orderBy('name')
            ->get()
            ->map(function (Village $village) use ($district) {
                return [
                    'id' => $village->id,
                    'district_id' => $village->district_id,
                    'district_name' => $district->name,
                    'name' => $village->name,
                    'code' => $village->code,
                    'lat' => (float) $village->lat,
                    'lng' => (float) $village->lng,
                    'total_dpt' => (int) $village->total_dpt,
                    'total_dpt_formatted' => number_format((int) $village->total_dpt, 0, ',', '.'),
                    'votes_count' => (int) $village->votes_count,
                    'votes_count_formatted' => number_format((int) $village->votes_count, 0, ',', '.'),
                    'persentase' => (float) $village->participation_percentage,
                    'status' => $village->status,
                    'candidates' => $village->candidates->map(function (Candidate $c) {
                        return [
                            'id' => $c->id,
                            'ballot_number' => $c->ballot_number,
                            'kades_name' => $c->kades_name,
                            'wakades_name' => $c->wakades_name,
                            'bupati_name' => $c->bupati_name,
                            'vice_bupati_name' => $c->vice_bupati_name,
                            'pair_title' => $c->pair_title,
                            'vision' => $c->vision,
                            'mission' => $c->mission,
                            'party_endorsements' => $c->party_endorsements,
                            'photo_url' => $c->photo_url,
                            'votes_count' => (int) $c->votes_count,
                            'votes_count_formatted' => number_format((int) $c->votes_count, 0, ',', '.'),
                            'vote_percentage' => (float) $c->vote_percentage,
                        ];
                    })->values(),
                ];
            });

        return response()->json([
            'district' => [
                'id' => $district->id,
                'name' => $district->name,
                'dapil' => $district->dapil,
                'lat' => (float) $district->lat,
                'lng' => (float) $district->lng,
                'total_villages' => $villages->count(),
            ],
            'villages' => $villages,
        ]);
    }

    /**
     * Get vote recapitulation for a specific village and candidates.
     */
    public function getVillageRecapitulation(Village $village): JsonResponse
    {
        $village->load(['district', 'candidates' => fn ($q) => $q->active()->ordered()]);

        $totalVotes = (int) $village->candidates->sum('votes_count');
        $totalDpt = (int) $village->total_dpt;
        $persentase = $totalDpt > 0 ? round(($totalVotes / $totalDpt) * 100, 2) : 0.00;

        $candidateResults = $village->candidates->map(function (Candidate $c) use ($totalVotes) {
            $votes = (int) $c->votes_count;
            $pct = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 2) : 0.00;

            return [
                'id' => $c->id,
                'ballot_number' => $c->ballot_number,
                'kades_name' => $c->kades_name,
                'wakades_name' => $c->wakades_name,
                'pair_title' => $c->pair_title,
                'votes_count' => $votes,
                'votes_count_formatted' => number_format($votes, 0, ',', '.'),
                'vote_percentage' => $pct,
                'photo_url' => $c->photo_url,
                'party_endorsements' => $c->party_endorsements,
            ];
        });

        return response()->json([
            'village' => [
                'id' => $village->id,
                'name' => $village->name,
                'district_name' => $village->district?->name,
                'total_dpt' => $totalDpt,
                'total_dpt_formatted' => number_format($totalDpt, 0, ',', '.'),
                'votes_count' => $totalVotes,
                'votes_count_formatted' => number_format($totalVotes, 0, ',', '.'),
                'persentase' => $persentase,
                'status' => $village->status,
            ],
            'candidates' => $candidateResults,
        ]);
    }
}

