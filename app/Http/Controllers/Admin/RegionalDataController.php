<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegionalDataController extends Controller
{
    /**
     * Display the regional subdistricts and polling stations overview.
     */
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? $request->query('q') : '';
        $rawDapil = $request->query('dapil');
        $rawStatus = $request->query('status');

        $dapilList = District::select('dapil')->distinct()->pluck('dapil');
        $allowedDapils = $dapilList->all();
        $allowedStatuses = ['Selesai', 'Sedang Berlangsung', 'Belum Dimulai'];

        // Strict whitelist validation: discard unrecognized filter parameters
        $dapilFilter = null;
        if (is_string($rawDapil) && in_array($rawDapil, $allowedDapils, true)) {
            $dapilFilter = $rawDapil;
        }

        $statusFilter = null;
        if (is_string($rawStatus) && in_array($rawStatus, $allowedStatuses, true)) {
            $statusFilter = $rawStatus;
        }

        $query = District::withCount('pollingStations');

        if ($search) {
            // Literal search: trim, cap, and escape LIKE wildcards instead of honoring them.
            $escapedSearch = addcslashes(mb_substr(trim((string) $search), 0, 64), '\\%_');
            $query->where(function ($q) use ($escapedSearch) {
                $q->where('name', 'like', "%{$escapedSearch}%")
                    ->orWhere('dapil', 'like', "%{$escapedSearch}%");
            });
        }

        if ($dapilFilter !== null) {
            $query->where('dapil', $dapilFilter);
        }

        if ($statusFilter !== null) {
            $query->where('status', $statusFilter);
        }

        $districts = $query->orderBy('id', 'asc')->paginate(15)->withQueryString();

        $stats = [
            'total_districts' => District::count(),
            'total_tps' => (int) District::sum('total_tps'),
            'total_dpt' => (int) District::sum('total_dpt'),
            'total_votes' => (int) District::sum('votes_count'),
            'tps_completed' => (int) District::sum('tps_completed'),
            'avg_participation' => District::count() > 0
                ? round(District::avg('persentase'), 1)
                : 0.0,
        ];

        return view('admin.regions.index', compact(
            'districts',
            'stats',
            'dapilList',
            'search',
            'dapilFilter',
            'statusFilter'
        ));
    }
}
