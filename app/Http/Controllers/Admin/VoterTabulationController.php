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
        $search = $request->query('q');
        $districtFilter = $request->query('district_id');
        $votedFilter = $request->query('has_voted');

        $query = Voter::with(['district', 'pollingStation']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($districtFilter) {
            $query->where('district_id', $districtFilter);
        }

        if ($votedFilter !== null && $votedFilter !== '') {
            $query->where('has_voted', (bool) $votedFilter);
        }

        $voters = $query->latest()->paginate(20)->withQueryString();

        $districts = District::orderBy('name')->get();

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
