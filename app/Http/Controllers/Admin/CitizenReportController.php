<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\PollingStation;
use App\Models\Voter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CitizenReportController extends Controller
{
    /**
     * Display citizen relocation reports.
     *
     * Tab "acc" lists approved reports; tab "baru" lists pending reports
     * waiting for officer verification (manual approve/reject workflow).
     */
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? $request->query('q') : '';
        $escapedSearch = $search
            ? addcslashes(mb_substr(trim((string) $search), 0, 64), '\\%_')
            : '';

        // Strict whitelist validation (matches ticket's two toggle buttons).
        $tab = (string) $request->query('tab', 'acc');
        if (! in_array($tab, ['acc', 'baru'], true)) {
            $tab = 'acc';
        }

        // Show one current row per NIK. Older rejected/revoked reports stay in
        // the table (and audit trail) without stacking the officer's queue.
        $latestPerNik = fn ($query) => $query
            ->selectRaw('MAX(id)')
            ->from('citizen_reports')
            ->groupBy('nik');

        $query = CitizenReport::query()->whereIn('id', $latestPerNik);

        if ($escapedSearch !== '') {
            $query->where(function ($q) use ($escapedSearch) {
                $q->where('nik', 'like', "%{$escapedSearch}%")
                    ->orWhere('name', 'like', "%{$escapedSearch}%");
            });
        }

        if ($tab === 'acc') {
            $query->whereIn('status', ['approved', 'revoked']);
        } else {
            $query->where('status', 'pending');
        }

        $reports = $query->with(['district', 'village'])
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'acc' => CitizenReport::whereIn('id', $latestPerNik)
                ->whereIn('status', ['approved', 'revoked'])
                ->count(),
            'baru' => CitizenReport::whereIn('id', $latestPerNik)
                ->where('status', 'pending')
                ->count(),
        ];

        return view('admin.citizen-reports.index', compact(
            'reports',
            'counts',
            'search',
            'tab'
        ));
    }

    /**
     * Approve a pending report and register the submitter as a Pilkades voter.
     */
    public function approve(CitizenReport $report): RedirectResponse
    {
        return $this->finalize($report, 'approved');
    }

    /**
     * Reject a pending report without registering a voter.
     */
    public function reject(CitizenReport $report): RedirectResponse
    {
        return $this->finalize($report, 'rejected');
    }

    /**
     * Revoke an approved report and remove its voter registration.
     *
     * A voter who already cast a ballot may never be deleted: the booth checks
     * voters.has_voted to enforce one vote per NIK, so deleting the record would
     * re-open the ballot for the same KTP.
     */
    public function revoke(Request $request, CitizenReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan penghapusan wajib diisi.',
            'reason.min' => 'Alasan minimal :min karakter agar dapat diaudit.',
            'reason.max' => 'Alasan maksimal :max karakter.',
        ]);

        if ($report->status !== 'approved') {
            return back()->with('error', 'Hanya laporan yang sudah di-acc yang dapat dihapus.');
        }

        $voter = Voter::where('nik', $report->nik)->first();

        if ($voter?->has_voted) {
            $votedAt = $voter->voted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB';

            return back()->with('error', "NIK {$report->masked_nik} sudah menggunakan hak pilih"
                .($votedAt ? " pada {$votedAt}" : '')
                .'. Data tidak dapat dihapus karena akan membuka peluang coblos ulang.');
        }

        DB::transaction(function () use ($report, $validated, $voter) {
            $voter?->delete();

            $report->update([
                'status' => 'revoked',
                'decision_reason' => $validated['reason'],
                'decided_by' => auth()->id(),
                'decided_at' => now(),
            ]);

            AuditLog::record(
                action: 'citizen_report.revoked',
                description: "Penghapusan laporan pindah domisili NIK {$report->nik} ({$report->name}). Alasan: {$validated['reason']}",
                target: $report,
                details: [
                    'nik' => $report->nik,
                    'name' => $report->name,
                    'village' => $report->village?->name,
                    'district' => $report->district?->name,
                    'reason' => $validated['reason'],
                    'voter_removed' => (bool) $voter,
                    'status' => 'revoked',
                ]
            );
        });

        return back()->with('success', "Laporan {$report->name} (NIK {$report->masked_nik}) dihapus. Pemilih terkait dicabut dari DPT.");
    }

    /**
     * Finalize a pending report (approve or reject) with audit trail.
     *
     * Only pending reports may transition: final decisions are immutable
     * from this page and re-submitting the action fails with a flash error.
     */
    protected function finalize(CitizenReport $report, string $status): RedirectResponse
    {
        if ($report->status !== 'pending') {
            return back()->with('error', 'Laporan ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($report, $status) {
            $report->update([
                'status' => $status,
                'decided_by' => auth()->id(),
                'decided_at' => now(),
            ]);

            if ($status === 'approved') {
                $this->registerVoter($report);
            }

            AuditLog::record(
                action: $status === 'approved' ? 'citizen_report.approved' : 'citizen_report.rejected',
                description: ($status === 'approved' ? 'Persetujuan' : 'Penolakan')
                    ." laporan pindah domisili NIK {$report->nik} ({$report->name}) asal {$report->origin_region} ke {$report->village?->name}, Kecamatan {$report->district?->name}.",
                target: $report,
                details: [
                    'nik' => $report->nik,
                    'name' => $report->name,
                    'origin_region' => $report->origin_region,
                    'district' => $report->district?->name,
                    'village' => $report->village?->name,
                    'status' => $status,
                ]
            );
        });

        return back()->with('success', $status === 'approved'
            ? "Laporan {$report->name} (NIK {$report->masked_nik}) disetujui. Pemilih terdaftar di {$report->village?->name}."
            : "Laporan {$report->name} (NIK {$report->masked_nik}) ditolak.");
    }

    /**
     * Register or relocate the voter record for an approved report.
     */
    protected function registerVoter(CitizenReport $report): void
    {
        $pollingStation = PollingStation::where('village_id', $report->village_id)->first();

        $voter = Voter::where('nik', $report->nik)->first();
        if ($voter) {
            $voter->update([
                'district_id' => $report->district_id,
                'village_id' => $report->village_id,
                'polling_station_id' => $pollingStation?->id ?? $voter->polling_station_id,
                'name' => $report->name,
            ]);
        } else {
            Voter::create([
                'district_id' => $report->district_id,
                'village_id' => $report->village_id,
                'polling_station_id' => $pollingStation?->id,
                'nik' => $report->nik,
                'name' => $report->name,
                'has_voted' => false,
            ]);
        }
    }
}
