<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoterTabulationController extends Controller
{
    /**
     * Display the voter (DPT) verification overview and records.
     */
    public function indexVoters(Request $request): View
    {
        $search = is_string($request->query('q')) ? $request->query('q') : '';
        $districtFilter = $request->query('district_id');
        $votedFilter = $request->query('has_voted');

        // Search is trusted as literal text: trim, cap length, escape LIKE wildcards.
        $escapedSearch = $search
            ? addcslashes(mb_substr(trim((string) $search), 0, 64), '\\%_')
            : '';

        $query = Voter::with(['district', 'pollingStation']);

        if ($escapedSearch !== '') {
            $query->where(function ($q) use ($escapedSearch) {
                $q->where('nik', 'like', "%{$escapedSearch}%")
                    ->orWhere('name', 'like', "%{$escapedSearch}%");
            });
        }

        $districts = District::orderBy('name')->get();
        $allowedDistrictIds = $districts->pluck('id')->all();

        // Strict whitelist validation: integer must exist in the database
        $validatedDistrictId = filter_var($districtFilter, FILTER_VALIDATE_INT);
        if ($validatedDistrictId !== false && in_array($validatedDistrictId, $allowedDistrictIds, true)) {
            $query->where('district_id', $validatedDistrictId);
            $districtFilter = (string) $validatedDistrictId;
        } else {
            $districtFilter = null;
        }

        // Strict whitelist validation: boolean representation only (0, 1, true, false)
        if (in_array($votedFilter, ['0', '1', 'true', 'false'], true)) {
            $isVoted = in_array($votedFilter, ['1', 'true'], true);
            $query->where('has_voted', $isVoted);
            $votedFilter = $isVoted ? '1' : '0';
        } else {
            $votedFilter = null;
        }

        $voters = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total_dpt' => District::sum('total_dpt'),
            'total_voters_registered' => Voter::count(),
            'total_voted' => Voter::where('has_voted', true)->count(),
            'turnout_percentage' => Voter::count() > 0
                ? round((Voter::where('has_voted', true)->count() / Voter::count()) * 100, 2)
                : 0.0,
        ];

        return view('admin.voters.index', compact(
            'voters',
            'districts',
            'stats',
            'search',
            'districtFilter',
            'votedFilter'
        ));
    }
}
