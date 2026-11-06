<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ElectionPhaseController extends Controller
{
    /**
     * Display the election phases and active lifecycle status.
     */
    public function index(): View
    {
        $setting = ElectionSetting::current();
        $candidateCount = Candidate::count();
        $totalDistricts = District::count();
        $totalTps = District::sum('total_tps');
        $totalDpt = District::sum('total_dpt');

        $phases = [
            [
                'key' => ElectionSetting::PHASE_DRAFT,
                'name' => 'Fase 1: Persiapan & Pendaftaran',
                'description' => 'Pendaftaran pasangan calon kepala desa & wakil kepala desa, verifikasi berkas, dan sinkronisasi baseline DPT.',
                'badge' => 'Persiapan',
                'is_active' => $setting->isDraft(),
                'icon' => 'app_registration',
            ],
            [
                'key' => ElectionSetting::PHASE_BERLANGSUNG,
                'name' => 'Fase 2: Pemungutan Suara Aktif',
                'description' => 'Bilik suara dibuka di seluruh 15.288 TPS se-Kabupaten Bogor. Warga dapat menyalurkan hak suara secara aman.',
                'badge' => 'Voting Aktif',
                'is_active' => $setting->isVotingActive(),
                'icon' => 'how_to_vote',
            ],
            [
                'key' => ElectionSetting::PHASE_SELESAI,
                'name' => 'Fase 3: Pemungutan Suara Selesai',
                'description' => 'Pemungutan suara ditutup. Rekapitulasi suara berjenjang di tingkat TPS dan 40 PPK Kecamatan.',
                'badge' => 'Rekapitulasi',
                'is_active' => $setting->isClosed(),
                'icon' => 'fact_check',
            ],
            [
                'key' => ElectionSetting::PHASE_HASIL_DIUMUMKAN,
                'name' => 'Fase 4: Hasil Resmi Diumumkan',
                'description' => 'Rapat pleno KPU menetapkan dan mempublikasikan hasil resmi pemenang Pilkada kepada publik.',
                'badge' => 'Hasil Publik',
                'is_active' => $setting->isAnnounced(),
                'icon' => 'military_tech',
            ],
        ];

        return view('admin.phases.index', compact(
            'setting',
            'phases',
            'candidateCount',
            'totalDistricts',
            'totalTps',
            'totalDpt'
        ));
    }

    /**
     * Update the current election lifecycle phase.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_phase' => ['required', 'string', 'in:Draft,Berlangsung,Selesai,Hasil Diumumkan,draft,berlangsung,selesai,hasil_diumumkan'],
            'transition_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = ElectionSetting::current();
        $oldPhase = $setting->current_phase;
        $targetPhase = ElectionSetting::normalizePhase($validated['current_phase']);

        // Check if transition is valid
        if (! $setting->canTransitionTo($targetPhase)) {
            return back()->withErrors([
                'current_phase' => "Transisi dari fase '{$oldPhase}' ke '{$targetPhase}' tidak diizinkan oleh sistem integritas pemilihan.",
            ]);
        }

        // Additional rule: cannot transition from Draft to Berlangsung if fewer than 2 candidates
        if ($setting->isDraft() && $targetPhase === ElectionSetting::PHASE_BERLANGSUNG) {
            if (Candidate::count() < 2) {
                return back()->withErrors([
                    'current_phase' => 'Minimal 2 pasangan calon harus terdaftar dan terverifikasi sebelum membuka pemungutan suara.',
                ]);
            }
        }

        $setting->current_phase = $targetPhase;
        $setting->phase_updated_at = now();

        // If transitioning to Hasil Diumumkan, auto publish results
        if ($targetPhase === ElectionSetting::PHASE_HASIL_DIUMUMKAN) {
            $setting->is_results_published = true;
            $setting->published_at = now();
        } elseif ($targetPhase === ElectionSetting::PHASE_DRAFT) {
            $setting->is_results_published = false;
        }

        $setting->save();

        // Record immutable audit log
        AuditLog::record(
            action: 'phase.transition',
            description: "Fase pemilihan berhasil dialihkan dari {$oldPhase} ke {$targetPhase}.".($validated['transition_reason'] ?? ''),
            target: $setting,
            details: [
                'old_phase' => $oldPhase,
                'new_phase' => $targetPhase,
                'reason' => $validated['transition_reason'] ?? null,
            ],
            oldValues: ['current_phase' => $oldPhase],
            newValues: ['current_phase' => $targetPhase]
        );

        return redirect()->route('admin.phases.index')
            ->with('status', "Fase pemilihan berhasil diperbarui menjadi: {$targetPhase}.");
    }
}
