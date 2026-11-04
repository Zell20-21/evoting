<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\District;
use App\Models\Village;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CandidateController extends Controller
{
    /**
     * Display a listing of registered candidate pairs.
     */
    public function index(Request $request): View
    {
        // Pilkada Kabupaten candidates (Bupati & Wakil Bupati)
        $bupatiCandidates = Candidate::whereNull('village_id')->ordered()->get();
        $candidates = $bupatiCandidates;
        $totalVotes = $bupatiCandidates->sum('votes_count');

        // All 40 districts with their sorted villages for dynamic filter
        $districts = District::with(['villages' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();
        $districtsJson = $districts->map(fn ($d) => [
            'id' => $d->id,
            'name' => $d->name,
            'villages' => $d->villages->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
            ])->values(),
        ])->values();

        $selectedDistrictId = $request->integer('district_id') ?: null;
        $selectedVillageId = $request->integer('village_id') ?: null;

        $selectedVillage = null;
        $villageCandidates = collect();

        if ($selectedVillageId) {
            $selectedVillage = Village::with('district')->find($selectedVillageId);
            if ($selectedVillage) {
                $selectedDistrictId = $selectedVillage->district_id;
                $villageCandidates = Candidate::where('village_id', $selectedVillageId)->ordered()->get();
            }
        }

        return view('admin.candidates.index', compact(
            'bupatiCandidates',
            'candidates',
            'totalVotes',
            'districts',
            'districtsJson',
            'selectedDistrictId',
            'selectedVillageId',
            'selectedVillage',
            'villageCandidates'
        ));
    }

    /**
     * Get candidate pairs of a specific village via JSON for the interactive filter.
     */
    public function villageCandidates(Village $village): JsonResponse
    {
        $village->load('district');
        $candidates = Candidate::where('village_id', $village->id)->ordered()->get();
        $totalVotes = $candidates->sum('votes_count');

        return response()->json([
            'success' => true,
            'village' => [
                'id' => $village->id,
                'name' => $village->name,
                'district_id' => $village->district_id,
                'district_name' => $village->district?->name,
                'total_dpt' => $village->total_dpt,
                'total_dpt_formatted' => number_format((int) $village->total_dpt, 0, ',', '.'),
                'votes_count' => $village->votes_count,
                'votes_count_formatted' => number_format((int) $village->votes_count, 0, ',', '.'),
                'persentase' => (float) $village->participation_percentage,
                'status' => $village->status,
            ],
            'total_votes' => $totalVotes,
            'total_votes_formatted' => number_format($totalVotes, 0, ',', '.'),
            'candidates' => $candidates->map(function (Candidate $c) use ($totalVotes) {
                $voteShare = $totalVotes > 0 ? round(($c->votes_count / $totalVotes) * 100, 1) : 0;

                return [
                    'id' => $c->id,
                    'ballot_number' => $c->ballot_number,
                    'kades_name' => $c->kades_name,
                    'wakades_name' => $c->wakades_name,
                    'photo_url' => $c->photo_url,
                    'vision' => $c->vision,
                    'mission' => $c->mission,
                    'is_active' => (bool) $c->is_active,
                    'votes_count' => (int) $c->votes_count,
                    'votes_count_formatted' => number_format((int) $c->votes_count, 0, ',', '.'),
                    'vote_share' => $voteShare,
                    'edit_url' => route('admin.candidates.edit', $c),
                    'delete_url' => route('admin.candidates.destroy', $c),
                ];
            }),
        ]);
    }

    /**
     * Show the form for registering a new candidate pair.
     */
    public function create(): View
    {
        $suggestedNumber = (Candidate::max('ballot_number') ?? 0) + 1;

        return view('admin.candidates.create', compact('suggestedNumber'));
    }

    /**
     * Store a newly created candidate pair in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $villageId = $request->input('village_id');

        $validated = $request->validate([
            'village_id' => ['nullable', 'exists:villages,id'],
            'ballot_number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('candidates', 'ballot_number')->where(function ($query) use ($villageId) {
                    return $villageId ? $query->where('village_id', $villageId) : $query->whereNull('village_id');
                }),
            ],
            'bupati_name' => ['required', 'string', 'max:255'],
            'vice_bupati_name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'vision' => ['required', 'string'],
            'mission' => ['required', 'string'],
            'party_endorsements' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('candidates', 'public');
        }

        $candidate = Candidate::create([
            'village_id' => $validated['village_id'] ?? null,
            'ballot_number' => $validated['ballot_number'],
            'bupati_name' => $validated['bupati_name'],
            'vice_bupati_name' => $validated['vice_bupati_name'],
            'photo_path' => $photoPath,
            'vision' => $validated['vision'],
            'mission' => $validated['mission'],
            'party_endorsements' => $validated['party_endorsements'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record(
            action: 'candidate.create',
            description: "Pasangan Calon No. Urut {$candidate->ballot_number} ({$candidate->bupati_name} & {$candidate->vice_bupati_name}) berhasil didaftarkan.",
            target: $candidate,
            details: [
                'ballot_number' => $candidate->ballot_number,
                'bupati_name' => $candidate->bupati_name,
                'vice_bupati_name' => $candidate->vice_bupati_name,
            ]
        );

        return redirect()->route('admin.candidates.index')
            ->with('status', "Paslon No. Urut {$candidate->ballot_number} berhasil didaftarkan.");
    }

    /**
     * Show the form for editing the specified candidate pair.
     */
    public function edit(Candidate $candidate): View
    {
        return view('admin.candidates.edit', compact('candidate'));
    }

    /**
     * Update the specified candidate pair in storage.
     */
    public function update(Request $request, Candidate $candidate): RedirectResponse
    {
        $villageId = $request->has('village_id') ? $request->input('village_id') : $candidate->village_id;

        $validated = $request->validate([
            'village_id' => ['nullable', 'exists:villages,id'],
            'ballot_number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('candidates', 'ballot_number')->where(function ($query) use ($villageId) {
                    return $villageId ? $query->where('village_id', $villageId) : $query->whereNull('village_id');
                })->ignore($candidate->id),
            ],
            'bupati_name' => ['required', 'string', 'max:255'],
            'vice_bupati_name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'vision' => ['required', 'string'],
            'mission' => ['required', 'string'],
            'party_endorsements' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = $candidate->only(['village_id', 'ballot_number', 'bupati_name', 'vice_bupati_name', 'photo_path', 'is_active']);

        if ($request->has('village_id')) {
            $candidate->village_id = $validated['village_id'] ?? null;
        }

        if ($request->hasFile('photo')) {
            // Delete old photo if it exists on public disk
            if ($candidate->photo_path && Storage::disk('public')->exists($candidate->photo_path)) {
                Storage::disk('public')->delete($candidate->photo_path);
            }
            $candidate->photo_path = $request->file('photo')->store('candidates', 'public');
        }

        $candidate->ballot_number = $validated['ballot_number'];
        $candidate->bupati_name = $validated['bupati_name'];
        $candidate->vice_bupati_name = $validated['vice_bupati_name'];
        $candidate->vision = $validated['vision'];
        $candidate->mission = $validated['mission'];
        $candidate->party_endorsements = $validated['party_endorsements'] ?? null;
        $candidate->is_active = $request->boolean('is_active', true);
        $candidate->save();

        AuditLog::record(
            action: 'candidate.update',
            description: "Data Paslon No. Urut {$candidate->ballot_number} ({$candidate->bupati_name} & {$candidate->vice_bupati_name}) berhasil diperbarui.",
            target: $candidate,
            details: [
                'ballot_number' => $candidate->ballot_number,
                'bupati_name' => $candidate->bupati_name,
                'vice_bupati_name' => $candidate->vice_bupati_name,
            ],
            oldValues: $oldValues,
            newValues: $candidate->only(['ballot_number', 'bupati_name', 'vice_bupati_name', 'photo_path', 'is_active'])
        );

        return redirect()->route('admin.candidates.index')
            ->with('status', "Data Paslon No. Urut {$candidate->ballot_number} berhasil diperbarui.");
    }

    /**
     * Remove the specified candidate pair from storage.
     */
    public function destroy(Candidate $candidate): RedirectResponse
    {
        $ballotNumber = $candidate->ballot_number;
        $names = "{$candidate->bupati_name} & {$candidate->vice_bupati_name}";

        // Delete photo if stored
        if ($candidate->photo_path && Storage::disk('public')->exists($candidate->photo_path)) {
            Storage::disk('public')->delete($candidate->photo_path);
        }

        $candidate->delete();

        AuditLog::record(
            action: 'candidate.delete',
            description: "Pasangan Calon No. Urut {$ballotNumber} ({$names}) telah dihapus dari sistem.",
            target: null,
            details: ['deleted_ballot_number' => $ballotNumber, 'names' => $names]
        );

        $redirectParams = [];
        if ($candidate->village_id) {
            $redirectParams = [
                'district_id' => $candidate->village?->district_id,
                'village_id' => $candidate->village_id,
            ];
        }

        return redirect()->route('admin.candidates.index', $redirectParams)
            ->with('status', "Paslon No. Urut {$ballotNumber} ({$names}) berhasil dihapus.");
    }
}
