<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display a paginated audit log trail of administrative actions.
     */
    public function index(Request $request): View
    {
        $search = $request->query('q');
        $actionFilter = $request->query('action');

        $query = AuditLog::with('user');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%");
            });
        }

        if ($actionFilter) {
            $query->where('action', $actionFilter);
        }

        $auditLogs = $query->latest('id')->paginate(20)->withQueryString();

        $actionTypes = AuditLog::select('action')->distinct()->pluck('action');

        $stats = [
            'total_logs' => AuditLog::count(),
            'today_logs' => AuditLog::whereDate('created_at', today())->count(),
            'unique_actions' => $actionTypes->count(),
        ];

        return view('admin.audit-logs.index', compact(
            'auditLogs',
            'actionTypes',
            'stats',
            'search',
            'actionFilter'
        ));
    }
}
