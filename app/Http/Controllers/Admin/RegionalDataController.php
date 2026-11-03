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
        $search = $request->query('q');
        $dapilFilter = $request->query('dapil');
        $statusFilter = $request->query('status');

        $query = District::withCount('pollingStations');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('dapil', 'like', "%{$search}%");
            });
        }

        if ($dapilFilter) {
            $query->where('dapil', $dapilFilter);
        }

        if ($statusFilter) {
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

        $dapilList = District::select('dapil')->distinct()->pluck('dapil');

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
