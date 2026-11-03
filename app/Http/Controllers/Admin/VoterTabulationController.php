<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\Voter;
use Illuminate\Http\RedirectResponse;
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

    /**
     * Display the official vote tabulation summary per candidate and district.
     */
    public function indexTabulation(): View
    {
        $setting = ElectionSetting::current();
        $candidates = Candidate::ordered()->get();
        $districts = District::orderBy('name')->get();

        $totalVotes = Candidate::sum('votes_count');
        $totalDpt = District::sum('total_dpt');
        $totalTps = District::sum('total_tps');
        $tpsCompleted = District::sum('tps_completed');

        $turnoutPercentage = $totalDpt > 0
            ? round(($totalVotes / $totalDpt) * 100, 2)
            : 0.0;

        $tpsPercentage = $totalTps > 0
            ? round(($tpsCompleted / $totalTps) * 100, 2)
            : 0.0;

        return view('admin.tabulation.index', compact(
            'setting',
            'candidates',
            'districts',
            'totalVotes',
            'totalDpt',
            'totalTps',
            'tpsCompleted',
            'turnoutPercentage',
            'tpsPercentage'
        ));
    }

    /**
     * Toggle the public visibility of election tabulation results.
     */
    public function togglePublication(Request $request): RedirectResponse
    {
        $setting = ElectionSetting::current();
        $previousState = $setting->is_results_published;
        $newState = ! $previousState;

        $setting->is_results_published = $newState;
        $setting->published_at = $newState ? now() : null;
        $setting->save();

        $action = $newState ? 'tabulation.publish' : 'tabulation.unpublish';
        $desc = $newState
            ? 'Super Admin mempublikasikan rekapitulasi hasil suara ke halaman publik.'
            : 'Super Admin menarik kembali publikasi rekapitulasi hasil suara dari halaman publik.';

        AuditLog::record(
            action: $action,
            description: $desc,
            target: $setting,
            details: [
                'is_results_published' => $newState,
                'published_at' => $setting->published_at?->toIso8601String(),
            ],
            oldValues: ['is_results_published' => $previousState],
            newValues: ['is_results_published' => $newState]
        );

        $statusMsg = $newState
            ? 'Hasil tabulasi suara resmi telah DIPUBLIKASIKAN ke halaman publik.'
            : 'Hasil tabulasi suara telah DISEMBUNYIKAN dari halaman publik.';

        return redirect()->route('admin.tabulation.index')->with('status', $statusMsg);
    }
}
