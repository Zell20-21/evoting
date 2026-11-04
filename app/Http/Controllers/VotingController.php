<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\District;
use App\Models\Village;
use Illuminate\Http\JsonResponse;

class VotingController extends Controller
{
    /**
     * Get all villages in a district along with participation statistics and candidates.
     * Parameter is strictly validated: integer ID or whitelist pattern for district name (letters, digits, spaces, dots, dashes; max 64 chars).
     */
    public function getDistrictVillages(string $districtNameOrId): JsonResponse
    {
        $district = null;

        if (is_numeric($districtNameOrId)) {
            $districtId = (int) $districtNameOrId;
            if ($districtId > 0 && $districtId <= 2147483647) {
                $district = District::find($districtId);
            }
        } else {
            $cleanName = trim($districtNameOrId);
            // Strict regex whitelist: letters, numbers, spaces, dots, dashes (no SQL metacharacters, quotes, or slashes)
            if (mb_strlen($cleanName) > 0 && mb_strlen($cleanName) <= 64 && preg_match('/^[\p{L}\p{N}\s\.\-]+$/u', $cleanName)) {
                $district = District::where('name', $cleanName)->first();
            }
        }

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
